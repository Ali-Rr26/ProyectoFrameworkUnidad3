<?php

namespace App\Http\Resources;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos visibles para el Visitante: sin RUC ni correo administrativo.
 *
 * @mixin Empresa
 */
class EmpresaPublicaResource extends JsonResource
{
    /** @var array<string, mixed>|null Estado de HorarioService::estado(), solo en el detalle. */
    private ?array $horario = null;

    /** @param  array<string, mixed>  $horario */
    public function conHorario(array $horario): static
    {
        $this->horario = $horario;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'zona_horaria' => $this->zona_horaria,
            'horario' => $this->when($this->horario !== null, $this->horario),
        ];
    }
}
