<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroRequest;
use App\Http\Resources\PerfilResource;
use App\Services\Usuarios\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegistroController extends Controller
{
    public function __invoke(RegistroRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->registrarCliente($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new PerfilResource($user->load(['role', 'empresa'])))->response()->setStatusCode(201);
    }
}
