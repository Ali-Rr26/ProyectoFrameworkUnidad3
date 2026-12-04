<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneHistorial;
use App\Models\Concerns\TieneUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EstadoPago $estado
 * @property MetodoPago $metodo
 * @property string $monto
 */
#[Fillable(['empresa_id', 'metodo', 'estado', 'monto', 'referencia', 'comprobante_path', 'ultimos4', 'idempotency_key'])]
#[Hidden(['comprobante_path', 'idempotency_key'])]
class Pago extends Model
{
    use BelongsToEmpresa, TieneHistorial, TieneUuid;

    protected function casts(): array
    {
        return [
            'estado' => EstadoPago::class,
            'metodo' => MetodoPago::class,
            'monto' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }
}
