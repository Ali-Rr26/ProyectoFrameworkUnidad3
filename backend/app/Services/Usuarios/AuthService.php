<?php

namespace App\Services\Usuarios;

use App\Enums\Rol;
use App\Exceptions\AccesoDenegadoException;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/** Credenciales y estado de la cuenta. La sesión HTTP la gestiona el controlador. */
class AuthService
{
    public function __construct(private readonly UserService $users) {}

    /** Devuelve el usuario si puede iniciar sesión (spec §4.9.6: rechaza inactivos y empresa suspendida). */
    public function verificarCredenciales(string $email, #[\SensitiveParameter] string $password): User
    {
        $user = User::query()->with(['role', 'empresa'])->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            event(new Failed('web', $user, ['email' => $email]));

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw AccesoDenegadoException::usuarioInactivo();
        }

        if ($user->empresa !== null && ! $user->empresa->activa) {
            throw AccesoDenegadoException::empresaSuspendida();
        }

        return $user;
    }

    /**
     * El registro público siempre crea Clientes; el rol nunca llega del cuerpo (spec §4.9.5).
     *
     * @param  array{nombre: string, email: string, telefono?: string|null, password: string}  $datos
     */
    public function registrarCliente(array $datos): User
    {
        $user = User::query()->create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'telefono' => $datos['telefono'] ?? null,
            'password' => $datos['password'],
            'role_id' => Role::porRol(Rol::Cliente)->id,
        ]);

        event(new Registered($user));

        return $user;
    }

    /** Siempre responde igual, exista o no el correo, para no revelar cuentas. */
    public function enviarEnlaceRestablecimiento(string $email): void
    {
        Password::sendResetLink(['email' => mb_strtolower(trim($email))]);
    }

    /** @param  array{token: string, email: string, password: string}  $datos */
    public function restablecerContrasena(array $datos): void
    {
        $estado = Password::reset(
            [...$datos, 'email' => mb_strtolower(trim($datos['email']))],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();
                $this->users->revocarSesiones($user);
                event(new PasswordReset($user));
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($estado)]);
        }
    }

    /**
     * Token personal para clientes externos (Authorization: Bearer). La base guarda solo
     * su hash; vence según SANCTUM_EXPIRATION y se revoca al desactivar al usuario.
     * La empresa no viaja en el token: se resuelve del usuario en cada petición.
     */
    public function emitirToken(User $user, string $dispositivo): NewAccessToken
    {
        $minutos = config('sanctum.expiration');

        return $user->createToken($dispositivo, ['*'], is_numeric($minutos) ? now()->addMinutes((int) $minutos) : null);
    }

    /** Revoca el token con el que se hizo la petición; la sesión de la SPA usa /auth/logout. */
    public function revocarTokenActual(User $user): void
    {
        $token = $user->currentAccessToken();

        // Sanctum tipa PersonalAccessToken, pero con la cookie de la SPA devuelve TransientToken.
        // @phpstan-ignore instanceof.alwaysTrue
        if (! $token instanceof PersonalAccessToken) {
            throw new OperacionNoPermitidaException('La sesión del navegador se cierra con /api/auth/logout.');
        }

        $token->delete();
    }
}
