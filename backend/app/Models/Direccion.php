<?php

namespace App\Models;

use App\Models\Concerns\TieneUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dirección de entrega guardada por el cliente. No pertenece a ninguna empresa: cada
 * pedido guarda su propia copia (`pedidos.direccion_entrega`).
 */
#[Fillable(['alias', 'calle', 'referencia', 'telefono'])]
class Direccion extends Model
{
    use TieneUuid;

    protected $table = 'direcciones';

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array{alias: string, calle: string, referencia: string|null, telefono: string} */
    public function copia(): array
    {
        return [
            'alias' => $this->alias,
            'calle' => $this->calle,
            'referencia' => $this->referencia,
            'telefono' => $this->telefono,
        ];
    }
}
