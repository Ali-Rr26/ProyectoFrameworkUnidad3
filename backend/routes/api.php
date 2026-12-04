<?php

use App\Http\Controllers\App\BloqueoMesaController;
use App\Http\Controllers\App\CategoriaController;
use App\Http\Controllers\App\CierreEspecialController;
use App\Http\Controllers\App\ConfiguracionController;
use App\Http\Controllers\App\DisponibilidadProductoController;
use App\Http\Controllers\App\HorarioController;
use App\Http\Controllers\App\ImagenProductoController;
use App\Http\Controllers\App\MesaController;
use App\Http\Controllers\App\ProductoController;
use App\Http\Controllers\App\UsuarioController;
use App\Http\Controllers\Auth\ContrasenaController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Plataforma\EmpresaController;
use App\Http\Controllers\Public\CatalogoController;
use App\Http\Controllers\Public\EmpresaController as EmpresaPublicaController;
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

Route::prefix('public')->name('public.')->group(function (): void {
    Route::get('/empresas', [EmpresaPublicaController::class, 'index'])->middleware('throttle:api')->name('empresas.index');

    // scopeBindings: `{producto}` se busca solo dentro de la empresa del slug.
    Route::prefix('empresas/{empresa:slug}')->middleware(['empresa', 'throttle:api'])->scopeBindings()->group(function (): void {
        Route::get('/', [EmpresaPublicaController::class, 'show'])->name('empresas.show');
        Route::get('/categorias', [CatalogoController::class, 'categorias'])->name('categorias');
        Route::get('/productos', [CatalogoController::class, 'productos'])->name('productos');
        Route::get('/horario', [CatalogoController::class, 'horario'])->name('horario');
        Route::get('/productos/{producto}/imagen', [CatalogoController::class, 'imagen'])->name('productos.imagen');
    });
});

Route::prefix('app')->name('app.')->middleware(['auth:sanctum', 'empresa', 'throttle:api'])->group(function (): void {
    Route::apiResource('usuarios', UsuarioController::class)->except('destroy');
    Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
    Route::post('/usuarios/{usuario}/activar', [UsuarioController::class, 'activar'])->name('usuarios.activar');

    // Catálogo y mesas: Administrador; disponibilidad y bloqueos: Supervisor.
    Route::apiResource('categorias', CategoriaController::class);
    Route::apiResource('productos', ProductoController::class);
    Route::post('/productos/{producto}/imagen', [ImagenProductoController::class, 'store'])->name('productos.imagen.store');
    Route::delete('/productos/{producto}/imagen', [ImagenProductoController::class, 'destroy'])->name('productos.imagen.destroy');
    Route::patch('/productos/{producto}/disponibilidad', DisponibilidadProductoController::class)->name('productos.disponibilidad');
    Route::apiResource('mesas', MesaController::class);
    Route::apiResource('mesas.bloqueos', BloqueoMesaController::class)->shallow()->only(['index', 'store', 'destroy']);

    // Horario, cierres y parámetros de la empresa.
    Route::get('/horario', [HorarioController::class, 'show'])->name('horario.show');
    Route::put('/horario', [HorarioController::class, 'update'])->name('horario.update');
    Route::apiResource('cierres-especiales', CierreEspecialController::class)->only(['index', 'store', 'destroy'])
        ->parameters(['cierres-especiales' => 'cierre']);
    Route::get('/configuracion', [ConfiguracionController::class, 'show'])->name('configuracion.show');
    Route::patch('/configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
});

Route::prefix('plataforma')->name('plataforma.')->middleware(['auth:sanctum', 'can:plataforma', 'throttle:api'])->group(function (): void {
    Route::apiResource('empresas', EmpresaController::class)->except('destroy');
    Route::post('/empresas/{empresa}/suspender', [EmpresaController::class, 'suspender'])->name('empresas.suspender');
    Route::post('/empresas/{empresa}/reactivar', [EmpresaController::class, 'reactivar'])->name('empresas.reactivar');
});
