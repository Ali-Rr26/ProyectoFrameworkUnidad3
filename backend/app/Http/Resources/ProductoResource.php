<?php

namespace App\Http\Resources;

use App\Models\Producto;
use App\Support\EmpresaActual;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Producto */
class ProductoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'categoria' => $this->whenLoaded('categoria', fn (): array => [
                'uuid' => $this->categoria->uuid,
                'nombre' => $this->categoria->nombre,
                'slug' => $this->categoria->slug,
            ]),
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'descripcion' => $this->descripcion,
            'precio' => $this->precio,
            'stock' => $this->stock,
            'disponible' => $this->disponible,
            'agotado' => ! $this->estaDisponible(),
            'imagen_url' => $this->imagenUrl(),
        ];
    }

    /** URL relativa (pasa por el proxy de la SPA); `v` invalida la caché al cambiar la imagen. */
    private function imagenUrl(): ?string
    {
        $empresa = app(EmpresaActual::class)->get();

        if ($this->imagen_path === null || $empresa === null) {
            return null;
        }

        return route('public.productos.imagen', [
            'empresa' => $empresa->slug,
            'producto' => $this->uuid,
            'v' => $this->updated_at?->getTimestamp(),
        ], absolute: false);
    }
}
