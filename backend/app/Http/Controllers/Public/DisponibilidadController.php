<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Reservas\ReservaService;
use App\Support\EmpresaActual;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Franjas reservables de un día para N personas (para elegir hora antes de reservar). */
class DisponibilidadController extends Controller
{
    public function __invoke(Request $request, EmpresaActual $empresaActual, ReservaService $reservas): JsonResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+60 days'],
            'personas' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        $empresa = $empresaActual->obtener();

        return response()->json(['data' => $reservas->disponibilidad(
            $empresa, CarbonImmutable::parse($datos['fecha'], $empresa->zona_horaria), (int) $datos['personas'],
        )]);
    }
}
