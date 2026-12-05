<?php

namespace Tests\Feature\Auth;

use App\Enums\Rol;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Autenticación sin estado con token Bearer (caso práctico U3 T4). */
class TokenTest extends TestCase
{
    use RefreshDatabase;

    private function emitir(User $user, string $password = 'password1'): TestResponse
    {
        return $this->postJson('/api/auth/tokens', [
            'email' => $user->email, 'password' => $password, 'dispositivo' => 'Thunder Client',
        ]);
    }

    public function test_emite_token_y_autentica_con_bearer_sin_cookie(): void
    {
        $operador = $this->personal(Rol::Operador, Empresa::factory()->create());

        $token = $this->emitir($operador)
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'Bearer')
            ->assertJsonPath('data.usuario.email', $operador->email)
            ->json('data.token');

        $this->assertNotNull($this->emitir($operador)->json('data.expira_en'));
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => $token]); // solo el hash

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.email', $operador->email);
        $this->withToken($token)->getJson('/api/app/pedidos')->assertOk();
    }

    public function test_revocar_invalida_el_token(): void
    {
        $user = User::factory()->create();
        $token = $this->emitir($user)->json('data.token');

        $this->withToken($token)->deleteJson('/api/auth/tokens/actual')->assertNoContent();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_credenciales_invalidas_o_usuario_inactivo_no_obtienen_token(): void
    {
        $user = User::factory()->create();
        $this->emitir($user, 'incorrecta')->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->emitir(User::factory()->inactivo()->create())->assertForbidden();

        $this->postJson('/api/auth/tokens', ['email' => $user->email, 'password' => 'password1'])
            ->assertUnprocessable()->assertJsonValidationErrors('dispositivo');
    }

    public function test_el_token_no_da_acceso_a_otra_empresa(): void
    {
        $operador = $this->personal(Rol::Operador, Empresa::factory()->create());
        $token = $this->emitir($operador)->json('data.token');

        $this->withToken($token)->getJson('/api/plataforma/empresas')->assertForbidden();
    }

    public function test_token_vencido_responde_401(): void
    {
        $token = $this->emitir(User::factory()->create())->json('data.token');

        $this->travel(1441)->minutes();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }
}
