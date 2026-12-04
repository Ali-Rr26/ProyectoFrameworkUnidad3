<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RestablecerContrasenaRequest;
use App\Http\Requests\Auth\SolicitarRestablecimientoRequest;
use App\Services\Usuarios\AuthService;
use Illuminate\Http\JsonResponse;

/** Recuperación de contraseña por correo (enlace a la SPA). */
class ContrasenaController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function solicitar(SolicitarRestablecimientoRequest $request): JsonResponse
    {
        $this->auth->enviarEnlaceRestablecimiento($request->string('email')->value());

        return response()->json([
            'message' => 'Si el correo está registrado, recibirá un enlace para restablecer su contraseña.',
        ]);
    }

    public function restablecer(RestablecerContrasenaRequest $request): JsonResponse
    {
        $this->auth->restablecerContrasena($request->validated());

        return response()->json(['message' => 'Su contraseña fue restablecida. Ya puede iniciar sesión.']);
    }
}
