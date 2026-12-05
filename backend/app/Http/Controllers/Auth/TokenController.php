<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TokenRequest;
use App\Http\Resources\PerfilResource;
use App\Models\User;
use App\Services\Usuarios\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Autenticación sin estado para clientes externos (Authorization: Bearer). Mismas reglas
 * que el login de la SPA: credenciales, usuario activo y empresa no suspendida.
 */
class TokenController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function store(TokenRequest $request): JsonResponse
    {
        $user = $this->auth->verificarCredenciales($request->string('email')->value(), $request->string('password')->value());
        $token = $this->auth->emitirToken($user, $request->string('dispositivo')->value());

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken, // se muestra una sola vez
                'tipo' => 'Bearer',
                'expira_en' => $token->accessToken->expires_at?->toIso8601String(),
                'usuario' => new PerfilResource($user),
            ],
        ], 201);
    }

    public function destroy(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->auth->revocarTokenActual($user);

        return response()->noContent();
    }
}
