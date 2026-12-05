<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Concerns\TieneHistorial;
use App\Models\Concerns\TieneUuid;
use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property EstadoReserva $estado
 * @property CarbonImmutable $inicio
 * @property CarbonImmutable $fin
 * @property int $personas
 */
#[Fillable(['user_id', 'codigo', 'estado', 'personas', 'inicio', 'fin', 'notas', 'idempotency_key'])]
class Reserva extends Model
{
    use BelongsToEmpresa, TieneHistorial, TieneUuid;

    protected function casts(): array
    {
        return [
            'estado' => EstadoReserva::class,
            'inicio' => 'immutable_datetime',
            'fin' => 'immutable_datetime',
            'personas' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ReservaMesa, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(ReservaMesa::class);
    }

    public function franja(): Franja
    {
        return new Franja($this->inicio, $this->fin);
    }

    public function esDe(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
