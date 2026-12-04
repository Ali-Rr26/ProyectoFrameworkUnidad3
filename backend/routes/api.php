<?php

use App\Http\Controllers\App\UsuarioController;
use App\Http\Controllers\Auth\ContrasenaController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Plataforma\EmpresaController;
use Illuminate\Support\Facades\Route;

// Grupos de rutas y su middleware: reglas/04-api-rest.md y reglas/05-middleware.md.

Route::get('/health', HealthController::class)->name('health');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/login', [SesionController::class, 'store'])->name('login');
        Route::post('/register', RegistroController::class)->name('register');
        Route::post('/forgot-password', [ContrasenaController::class, 'solicitar'])->name('password.email');
        Route::post('/reset-password', [ContrasenaController::class, 'restablecer'])->name('password.update');
    });

    // `me` se consulta en cada carga de la SPA: usa el límite general, no el de credenciales.
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('/me', [SesionController::class, 'show'])->name('me');
        Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');
    });
});

Route::prefix('app')->name('app.')->middleware(['auth:sanctum', 'empresa', 'throttle:api'])->group(function (): void {
    Route::apiResource('usuarios', UsuarioController::class)->except('destroy');
    Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
    Route::post('/usuarios/{usuario}/activar', [UsuarioController::class, 'activar'])->name('usuarios.activar');
});

Route::prefix('plataforma')->name('plataforma.')->middleware(['auth:sanctum', 'can:plataforma', 'throttle:api'])->group(function (): void {
    Route::apiResource('empresas', EmpresaController::class)->except('destroy');
    Route::post('/empresas/{empresa}/suspender', [EmpresaController::class, 'suspender'])->name('empresas.suspender');
    Route::post('/empresas/{empresa}/reactivar', [EmpresaController::class, 'reactivar'])->name('empresas.reactivar');
});
