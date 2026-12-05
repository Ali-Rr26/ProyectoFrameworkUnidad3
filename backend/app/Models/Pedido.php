<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneHistorial;
use App\Models\Concerns\TieneUuid;
use Database\Factories\PedidoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property EstadoPedido $estado
 * @property string $total
 */
#[Fillable(['user_id', 'codigo', 'estado', 'total', 'notas', 'idempotency_key'])]
class Pedido extends Model
{
    /** @use HasFactory<PedidoFactory> */
    use BelongsToEmpresa, HasFactory, TieneHistorial, TieneUuid;

    protected function casts(): array
    {
        return [
            'estado' => EstadoPedido::class,
            'total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<PedidoItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    /**
     * Pago vigente (no rechazado); a lo sumo uno por pedido (índice único parcial).
     *
     * @return HasOne<Pago, $this>
     */
    public function pagoVigente(): HasOne
    {
        return $this->hasOne(Pago::class)->where('estado', '<>', EstadoPago::Rechazado->value);
    }

    /**
     * Último intento de pago, vigente o rechazado.
     *
     * @return HasOne<Pago, $this>
     */
    public function ultimoPago(): HasOne
    {
        return $this->hasOne(Pago::class)->latestOfMany();
    }

    public function esDe(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
