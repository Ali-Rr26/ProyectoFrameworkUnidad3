<?php

namespace App\Services\Reportes;

use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta de auditoría compartida por la empresa y la plataforma. El Supervisor solo ve
 * operaciones (estados, cancelaciones, reembolsos, mesas), no usuarios ni configuración
 * (spec §4.9.3 `auditoria.operaciones` vs `auditoria.completa`).
 */
class AuditoriaQuery
{
    /** Prefijos de acción que son «operaciones». */
    public const OPERACIONES = ['pedido_', 'pago_', 'reserva_', 'mesa_', 'disponibilidad_'];

    /** @return Builder<AuditLog> */
    public function listar(CarbonImmutable $desde, CarbonImmutable $hasta, ?string $accion, bool $soloOperaciones): Builder
    {
        return AuditLog::query()
            ->with('user')
            ->whereBetween('created_at', [$desde->utc(), $hasta->utc()])
            ->when($accion, fn (Builder $q, string $a) => $q->where('accion', $a))
            ->when($soloOperaciones, fn (Builder $q) => $q->where(function (Builder $q): void {
                foreach (self::OPERACIONES as $prefijo) {
                    $q->orWhere('accion', 'like', $prefijo.'%');
                }
            }))
            ->latest('created_at')->latest('id');
    }
}
