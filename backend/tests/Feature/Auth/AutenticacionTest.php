<?php

namespace Tests\Feature\Auth;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use App\Notifications\RestablecerContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_correcto_devuelve_perfil_con_permisos(): void
    {
        $user = $this->personal(Rol::Operador);

        $this->spa()->postJson('/api/auth/login', ['email' => strtoupper($user->email), 'password' => 'password1'])
            ->assertOk()
            ->assertJsonPath('data.uuid', $user->uuid)
            ->assertJsonPath('data.rol.slug', 'operador')
            ->assertJsonPath('data.empresa.uuid', $user->empresa->uuid)
            ->assertJsonMissingPath('data.id')
            ->assertJsonFragment(['pedidos.procesar']);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_con_credenciales_invalidas_responde_422_y_se_audita(): void
    {
        $user = User::factory()->create();

        $this->spa()->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'incorrecta1'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDACION')
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
        $this->assertDatabaseHas(AuditLog::class, ['accion' => 'login_fallido']);
    }

    public function test_login_rechaza_usuario_inactivo(): void
    {
        $user = User::factory()->inactivo()->create();

        $this->spa()->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password1'])
            ->assertForbidden()
            ->assertJsonPath('code', 'USUARIO_INACTIVO');
    }

    public function test_login_rechaza_personal_de_empresa_suspendida(): void
    {
        $user = $this->personal(Rol::Administrador, Empresa::factory()->suspendida()->create());

        $this->spa()->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password1'])
            ->assertForbidden()
            ->assertJsonPath('code', 'EMPRESA_SUSPENDIDA');
    }

    public function test_login_limita_a_cinco_intentos_por_minuto(): void
    {
        $datos = ['email' => 'nadie@correo.test', 'password' => 'incorrecta1'];

        foreach (range(1, 5) as $intento) {
            $this->spa()->postJson('/api/auth/login', $datos)->assertStatus(422);
        }

        $this->spa()->postJson('/api/auth/login', $datos)
            ->assertStatus(429)
            ->assertJsonPath('code', 'DEMASIADAS_SOLICITUDES');
    }

    public function test_registro_siempre_crea_cliente_aunque_se_envie_otro_rol(): void
    {
        $this->spa()->postJson('/api/auth/register', [
            'nombre' => 'Carla Ruiz',
            'email' => 'Carla@Correo.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'rol' => 'superadmin',
            'role_id' => 5,
            'empresa_id' => 1,
        ])->assertCreated()->assertJsonPath('data.rol.slug', 'cliente')->assertJsonPath('data.empresa', null);

        $user = User::query()->where('email', 'carla@correo.test')->firstOrFail();
        $this->assertTrue($user->role->esRol(Rol::Cliente));
        $this->assertNull($user->empresa_id);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_registro_valida_datos_con_mensajes_en_espanol(): void
    {
        User::factory()->create(['email' => 'repetido@correo.test']);

        $this->spa()->postJson('/api/auth/register', [
            'nombre' => '',
            'email' => 'REPETIDO@correo.test',
            'password' => 'corta',
            'password_confirmation' => 'otra',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'email', 'password'])
            ->assertJsonPath('errors.nombre.0', 'El campo nombre es obligatorio.')
            ->assertJsonPath('errors.email.0', 'El valor de correo electrónico ya está registrado.');
    }

    public function test_me_requiere_sesion_y_devuelve_permisos(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized()->assertJsonPath('code', 'NO_AUTENTICADO');

        $cliente = User::factory()->create();

        $respuesta = $this->actingAs($cliente)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $cliente->email);

        $this->assertEqualsCanonicalizing(
            array_map(fn ($p) => $p->value, Rol::Cliente->permisos()),
            $respuesta->json('data.permisos'),
        );
    }

    public function test_logout_cierra_la_sesion(): void
    {
        $user = User::factory()->create();

        $this->spa()->actingAs($user)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_recuperacion_de_contrasena_envia_correo_en_cola_y_restablece(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->spa()->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
        $this->spa()->postJson('/api/auth/forgot-password', ['email' => 'inexistente@correo.test'])
            ->assertOk()
            ->assertJsonPath('message', 'Si el correo está registrado, recibirá un enlace para restablecer su contraseña.');

        $token = null;
        Notification::assertSentTo($user, RestablecerContrasena::class, function (RestablecerContrasena $n) use (&$token, $user): bool {
            $token = $n->token;

            return str_contains($n->toMail($user)->actionUrl, config('plataforma.frontend_url').'/restablecer-contrasena?token=');
        });

        $this->spa()->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'nuevaClave9',
            'password_confirmation' => 'nuevaClave9',
        ])->assertOk();

        $this->spa()->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'nuevaClave9'])->assertOk();
    }

    public function test_restablecer_con_token_invalido_responde_422(): void
    {
        $user = User::factory()->create();
        Password::createToken($user);

        $this->spa()->postJson('/api/auth/reset-password', [
            'token' => 'token-invalido',
            'email' => $user->email,
            'password' => 'nuevaClave9',
            'password_confirmation' => 'nuevaClave9',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
