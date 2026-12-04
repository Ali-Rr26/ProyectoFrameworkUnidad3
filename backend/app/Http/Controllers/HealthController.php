<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Estado del servicio: verifica que la API responde y que la base de datos
 * es accesible. No expone detalles internos del error.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $database = true;

        try {
            DB::select('select 1');
        } catch (Throwable $e) {
            $database = false;
            Log::warning('Health check: base de datos no disponible', ['exception' => $e::class]);
        }

        return response()->json([
            'status' => $database ? 'ok' : 'degraded',
            'database' => $database ? 'ok' : 'unavailable',
            'time' => now()->toIso8601String(),
        ], $database ? 200 : 503);
    }
}
