<?php

namespace App\Services\Catalogo;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Listado de productos de la empresa actual con filtros `?categoria=slug`,
 * `?buscar=texto` y `?disponible=1`; lo comparten la zona del personal y el catálogo público.
 */
class ProductoQuery
{
    /** @return Builder<Producto> */
    public function listar(Request $request, bool $soloVisibles): Builder
    {
        return Producto::query()
            ->with('categoria')
            ->when($soloVisibles, fn (Builder $q) => $q->whereRelation('categoria', 'activa', true))
            ->when($request->filled('categoria'), fn (Builder $q) => $q->whereRelation('categoria', 'slug', $request->string('categoria')->value()))
            ->when($request->filled('buscar'), fn (Builder $q) => $q->whereLike('nombre', '%'.$request->string('buscar')->value().'%', caseSensitive: false))
            ->when($request->has('disponible'), fn (Builder $q) => $q->where('disponible', $request->boolean('disponible')))
            ->orderBy('nombre');
    }
}
