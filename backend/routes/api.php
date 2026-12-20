<?php

use App\Http\Controllers\App\AuditoriaController;
use App\Http\Controllers\App\BloqueoMesaController;
use App\Http\Controllers\App\CategoriaController;
use App\Http\Controllers\App\CierreEspecialController;
use App\Http\Controllers\App\ConfiguracionController;
use App\Http\Controllers\App\DisponibilidadProductoController;
use App\Http\Controllers\App\HorarioController;
use App\Http\Controllers\App\ImagenProductoController;
use App\Http\Controllers\App\MesaController;
use App\Http\Controllers\App\PagoController;
use App\Http\Controllers\App\PedidoController;
use App\Http\Controllers\App\ProductoController;
use App\Http\Controllers\App\ReporteController;
use App\Http\Controllers\App\ReservaController;
use App\Http\Controllers\App\TransicionPedidoController;
use App\Http\Controllers\App\UsuarioController;
use App\Http\Controllers\App\ZonaEnvioController;
use App\Http\Controllers\Auth\ContrasenaController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\Auth\TokenController;
use App\Http\Controllers\Cliente\DireccionController;
use App\Http\Controllers\Cliente\PagoController as PagoClienteController;
use App\Http\Controllers\Cliente\PedidoController as PedidoClienteController;
use App\Http\Controllers\Cliente\ReservaController as ReservaClienteController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Plataforma\EmpresaController;
use App\Http\Controllers\Plataforma\ReporteController as ReportePlataformaController;
use App\Http\Controllers\Plataforma\UsuarioController as UsuarioPlataformaController;
use App\Http\Controllers\Public\CatalogoController;
use App\Http\Controllers\Public\DisponibilidadController;
use App\Http\Controllers\Public\EmpresaController as EmpresaPublicaController;
use App\Http\Controllers\Public\EntregaController;
use Illuminate\Support\Facades\Route;

// Grupos de rutas y su middleware: reglas/04-api-rest.md y reglas/05-middleware.md.

Route::get('/health', HealthController::class)->name('health');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/login', [SesionController::class, 'store'])->name('login');
        Route::post('/register', RegistroController::class)->name('register');
        Route::post('/forgot-password', [ContrasenaController::class, 'solicitar'])->name('password.email');
        Route::post('/reset-password', [ContrasenaController::class, 'restablecer'])->name('password.update');
        // Clientes externos (Thunder Client, móvil): token Bearer en vez de cookie.
        Route::post('/tokens', [TokenController::class, 'store'])->name('tokens.store');
    });

    // `me` se consulta en cada carga de la SPA: usa el límite general, no el de credenciales.
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('/me', [SesionController::class, 'show'])->name('me');
        Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');
        Route::delete('/tokens/actual', [TokenController::class, 'destroy'])->name('tokens.destroy');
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
        Route::get('/entrega', EntregaController::class)->name('entrega');
        Route::get('/disponibilidad', DisponibilidadController::class)->name('disponibilidad');
        Route::get('/productos/{producto}/imagen', [CatalogoController::class, 'imagen'])->name('productos.imagen');
    });
});

// Cliente: sus pedidos en cualquier cafetería; crear pedido fija la empresa del slug.
Route::prefix('cliente')->name('cliente.')->middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::post('/empresas/{empresa:slug}/pedidos', [PedidoClienteController::class, 'store'])->middleware('empresa')->name('pedidos.store');
    Route::post('/empresas/{empresa:slug}/envio/cotizar', [PedidoClienteController::class, 'cotizar'])->middleware('empresa')->name('envio.cotizar');
    Route::post('/empresas/{empresa:slug}/reservas', [ReservaClienteController::class, 'store'])->middleware('empresa')->name('reservas.store');
    Route::get('/reservas', [ReservaClienteController::class, 'index'])->name('reservas.index');
    Route::get('/reservas/{reserva}', [ReservaClienteController::class, 'show'])->name('reservas.show');
    Route::post('/reservas/{reserva}/cancelar', [ReservaClienteController::class, 'cancelar'])->name('reservas.cancelar');
    Route::apiResource('direcciones', DireccionController::class)->except('show')->parameters(['direcciones' => 'direccion']);
    Route::get('/pedidos', [PedidoClienteController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/{pedido}', [PedidoClienteController::class, 'show'])->name('pedidos.show');
    Route::get('/pedidos/{pedido}/comprobante-pdf', [PedidoClienteController::class, 'comprobante'])->name('pedidos.comprobante');
    Route::post('/pedidos/{pedido}/cancelar', [PedidoClienteController::class, 'cancelar'])->name('pedidos.cancelar');
    Route::post('/pedidos/{pedido}/pago/tarjeta', [PagoClienteController::class, 'tarjeta'])->name('pedidos.pago.tarjeta');
    Route::post('/pedidos/{pedido}/pago/comprobante', [PagoClienteController::class, 'comprobante'])->name('pedidos.pago.comprobante');
    Route::get('/pagos/{pago}/comprobante', [PagoClienteController::class, 'descargarComprobante'])->name('pagos.comprobante');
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
    Route::apiResource('zonas-envio', ZonaEnvioController::class)->except('destroy')->parameters(['zonas-envio' => 'zona']);

    // Pedidos: Operador procesa; Supervisor cancela confirmados y anula (spec §1.3).
    Route::get('/pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show'])->name('pedidos.show');
    Route::get('/pedidos/{pedido}/comprobante-pdf', [PedidoController::class, 'comprobante'])->name('pedidos.comprobante');
    foreach (['confirmar', 'preparar', 'listo', 'entregar', 'cancelar', 'anular'] as $accion) {
        Route::post("/pedidos/{pedido}/{$accion}", [TransicionPedidoController::class, $accion])->name("pedidos.{$accion}");
    }
    // Domicilio: asignar repartidor y salida («Enviado» del caso práctico).
    Route::post('/pedidos/{pedido}/repartidor', [TransicionPedidoController::class, 'asignarRepartidor'])->name('pedidos.repartidor');
    Route::post('/pedidos/{pedido}/en-camino', [TransicionPedidoController::class, 'enCamino'])->name('pedidos.en-camino');
    // Equivalente REST del caso práctico: el estado destino va en el cuerpo.
    Route::put('/pedidos/{pedido}/estado', [TransicionPedidoController::class, 'actualizar'])->name('pedidos.estado');
    // Reservas: Operador gestiona; Supervisor aprueba o rechaza grupos grandes (spec §1.3).
    Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index');
    Route::get('/reservas/{reserva}', [ReservaController::class, 'show'])->name('reservas.show');
    Route::get('/reservas/{reserva}/mesas-disponibles', [ReservaController::class, 'mesasDisponibles'])->name('reservas.mesas-disponibles');
    foreach (['aprobar' => 'aprobar', 'rechazar' => 'rechazar', 'checkin' => 'checkin', 'completar' => 'completar', 'no-asistio' => 'noAsistio', 'cancelar' => 'cancelar'] as $ruta => $metodo) {
        Route::post("/reservas/{reserva}/{$ruta}", [ReservaController::class, $metodo])->name("reservas.{$ruta}");
    }
    // Reportes: del día (Supervisor) e históricos con ?formato=csv (Administrador); auditoría.
    Route::get('/reportes/hoy', [ReporteController::class, 'hoy'])->name('reportes.hoy');
    foreach (['ventas', 'productos', 'reservas'] as $reporte) {
        Route::get("/reportes/{$reporte}", [ReporteController::class, $reporte])->name("reportes.{$reporte}");
    }
    Route::get('/auditoria', AuditoriaController::class)->name('auditoria');
    Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
    Route::post('/pagos/{pago}/aprobar', [PagoController::class, 'aprobar'])->name('pagos.aprobar');
    Route::post('/pagos/{pago}/rechazar', [PagoController::class, 'rechazar'])->name('pagos.rechazar');
    Route::post('/pagos/{pago}/reembolsar', [PagoController::class, 'reembolsar'])->name('pagos.reembolsar');
    Route::get('/pagos/{pago}/comprobante', [PagoController::class, 'comprobante'])->name('pagos.comprobante');
});

Route::prefix('plataforma')->name('plataforma.')->middleware(['auth:sanctum', 'can:plataforma', 'throttle:api'])->group(function (): void {
    Route::apiResource('empresas', EmpresaController::class)->except('destroy');
    Route::post('/empresas/{empresa}/suspender', [EmpresaController::class, 'suspender'])->name('empresas.suspender');
    Route::post('/empresas/{empresa}/reactivar', [EmpresaController::class, 'reactivar'])->name('empresas.reactivar');
    Route::get('/usuarios', [UsuarioPlataformaController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UsuarioPlataformaController::class, 'store'])->name('usuarios.store');
    Route::post('/usuarios/{usuario}/desactivar', [UsuarioPlataformaController::class, 'desactivar'])->name('usuarios.desactivar');
    Route::post('/usuarios/{usuario}/activar', [UsuarioPlataformaController::class, 'activar'])->name('usuarios.activar');
    Route::get('/reportes/empresas', [ReportePlataformaController::class, 'empresas'])->name('reportes.empresas');
    Route::get('/auditoria', [ReportePlataformaController::class, 'auditoria'])->name('auditoria');
});
