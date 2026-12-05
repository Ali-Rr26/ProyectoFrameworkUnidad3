<?php

namespace App\Http\Controllers\App;

use App\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reportes\PeriodoRequest;
use App\Models\Empresa;
use App\Services\Reportes\ReporteService;
use App\Support\Csv;
use App\Support\EmpresaActual;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes de la empresa (spec §4.9.3): el del día para el Supervisor
 * (`reportes.operativos`); históricos y CSV para el Administrador (`reportes.completos`).
 */
class ReporteController extends Controller
{
    public function __construct(private readonly ReporteService $reportes, private readonly EmpresaActual $empresaActual) {}

    public function hoy(): JsonResponse
    {
        Gate::authorize(Permiso::ReportesOperativos->value);

        return response()->json(['data' => $this->reportes->delDia($this->empresaActual->obtener())]);
    }

    public function ventas(PeriodoRequest $request): JsonResponse|StreamedResponse
    {
        [$empresa, $desde, $hasta] = $this->contexto($request);
        $filas = $this->reportes->ventasPorDia($empresa, $desde, $hasta)->map(fn (object $f): array => (array) $f);

        return $this->responder($request, 'ventas', ['fecha', 'pedidos', 'subtotal', 'envios', 'total'], $filas->all());
    }

    public function productos(PeriodoRequest $request): JsonResponse|StreamedResponse
    {
        [$empresa, $desde, $hasta] = $this->contexto($request);
        $filas = $this->reportes->masVendidos($empresa, $desde, $hasta)->map(fn (object $f): array => (array) $f);

        return $this->responder($request, 'productos-mas-vendidos', ['producto', 'cantidad', 'importe'], $filas->all());
    }

    public function reservas(PeriodoRequest $request): JsonResponse|StreamedResponse
    {
        [$empresa, $desde, $hasta] = $this->contexto($request);

        return $this->responder($request, 'reservas', [
            'fecha', 'reservas', 'personas', 'completadas', 'no_asistio', 'canceladas', 'rechazadas', 'tasa_inasistencia', 'ocupacion',
        ], $this->reportes->reservasPorDia($empresa, $desde, $hasta));
    }

    /** @return array{0: Empresa, 1: CarbonImmutable, 2: CarbonImmutable} */
    private function contexto(PeriodoRequest $request): array
    {
        Gate::authorize(Permiso::ReportesCompletos->value);
        $empresa = $this->empresaActual->obtener();

        return [$empresa, ...$request->periodo($empresa->zona_horaria)];
    }

    /**
     * @param  list<string>  $columnas
     * @param  list<array<string, mixed>>  $filas
     */
    private function responder(PeriodoRequest $request, string $nombre, array $columnas, array $filas): JsonResponse|StreamedResponse
    {
        if ($request->csv()) {
            $slug = $this->empresaActual->obtener()->slug;

            return Csv::descargar("{$nombre}-{$slug}.csv", $columnas, array_map(
                fn (array $f): array => array_map(fn (string $c): mixed => $f[$c] ?? null, $columnas), $filas,
            ));
        }

        return response()->json(['data' => $filas]);
    }
}
