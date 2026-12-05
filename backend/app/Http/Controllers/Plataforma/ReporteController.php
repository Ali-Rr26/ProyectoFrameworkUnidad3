<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reportes\PeriodoRequest;
use App\Http\Resources\AuditLogResource;
use App\Services\Reportes\AuditoriaQuery;
use App\Services\Reportes\ReporteService;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reportes y auditoría globales: solo el Superadmin (grupo /api/plataforma, `can:plataforma`). */
class ReporteController extends Controller
{
    private const ZONA = 'America/Guayaquil';

    public function empresas(PeriodoRequest $request, ReporteService $reportes): JsonResponse|StreamedResponse
    {
        [$desde, $hasta] = $request->periodo(self::ZONA);
        $filas = $reportes->porEmpresa($desde, $hasta)->map(fn (object $f): array => (array) $f)->all();

        return $request->csv()
            ? Csv::descargar('reporte-empresas.csv', ['nombre', 'slug', 'activa', 'pedidos', 'ventas', 'reservas', 'no_asistio'], $filas)
            : response()->json(['data' => $filas]);
    }

    public function auditoria(PeriodoRequest $request, AuditoriaQuery $auditoria): AnonymousResourceCollection
    {
        $request->validate(['accion' => ['sometimes', 'string', 'max:60']]);
        [$desde, $hasta] = $request->periodo(self::ZONA);

        return AuditLogResource::collection(
            $auditoria->listar($desde, $hasta, $request->input('accion'), false)->with('empresa')->paginate($this->porPagina($request)),
        );
    }
}
