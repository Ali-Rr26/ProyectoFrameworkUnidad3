<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\PerfilResource;
use App\Services\Usuarios\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** Sesión de la SPA con Sanctum (cookie HttpOnly + CSRF). */
class SesionController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function store(LoginRequest $request): PerfilResource
    {
        $user = $this->auth->verificarCredenciales($request->string('email')->value(), $request->string('password')->value());

        Auth::guard('web')->login($user, $request->boolean('recordar'));
        $request->session()->regenerate();

        return new PerfilResource($user);
    }

    public function show(Request $request): PerfilResource
    {
        return new PerfilResource($request->user()->load(['role', 'empresa']));
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
