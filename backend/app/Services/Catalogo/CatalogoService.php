<?php

namespace App\Services\Catalogo;

use App\Events\AccionAuditable;
use App\Exceptions\OperacionNoPermitidaException;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Catálogo de la empresa: categorías, productos, precios e imágenes (Administrador). */
class CatalogoService
{
    /** Disco privado: las imágenes se sirven por un endpoint (reglas/10). */
    private const DISCO = 'local';

    /** @param  array{nombre: string, orden?: int, activa?: bool}  $datos */
    public function crearCategoria(Empresa $empresa, array $datos): Categoria
    {
        return $empresa->categorias()->create([...$datos, 'slug' => $this->slugUnico($empresa, 'categorias', $datos['nombre'])]);
    }

    /** @param  array{nombre?: string, orden?: int, activa?: bool}  $datos */
    public function actualizarCategoria(Categoria $categoria, array $datos): Categoria
    {
        if (isset($datos['nombre']) && $datos['nombre'] !== $categoria->nombre) {
            $datos['slug'] = $this->slugUnico($categoria->empresa()->firstOrFail(), 'categorias', $datos['nombre'], $categoria->id);
        }

        $categoria->update($datos);

        return $categoria;
    }

    public function eliminarCategoria(Categoria $categoria): void
    {
        if ($categoria->productos()->exists()) {
            throw new OperacionNoPermitidaException('La categoría tiene productos. Muévalos o desactive la categoría.');
        }

        $categoria->delete();
    }

    /** @param  array<string, mixed>  $datos  `categoria_id` ya resuelto dentro de la empresa. */
    public function crearProducto(Empresa $empresa, array $datos): Producto
    {
        return $empresa->productos()->create([...$datos, 'slug' => $this->slugUnico($empresa, 'productos', $datos['nombre'])]);
    }

    /** @param  array<string, mixed>  $datos */
    public function actualizarProducto(Producto $producto, array $datos, User $actor): Producto
    {
        return DB::transaction(function () use ($producto, $datos, $actor): Producto {
            $precioAnterior = $producto->precio;

            if (isset($datos['nombre']) && $datos['nombre'] !== $producto->nombre) {
                $datos['slug'] = $this->slugUnico($producto->empresa()->firstOrFail(), 'productos', $datos['nombre'], $producto->id);
            }

            $producto->update($datos);

            // Cambios de precio quedan auditados (spec §4.9.5).
            if ($producto->wasChanged('precio')) {
                event(new AccionAuditable('precio_cambiado', $actor, $producto, ['precio' => $precioAnterior], ['precio' => $producto->precio], $producto->empresa_id));
            }

            return $producto;
        });
    }

    public function eliminarProducto(Producto $producto): void
    {
        $imagen = $producto->imagen_path;
        $producto->delete();

        if ($imagen !== null) {
            Storage::disk(self::DISCO)->delete($imagen);
        }
    }

    /** Guarda la imagen en `empresas/{id}/productos/` y reemplaza la anterior. */
    public function guardarImagen(Producto $producto, UploadedFile $archivo): Producto
    {
        $anterior = $producto->imagen_path;
        $ruta = $archivo->storeAs(
            "empresas/{$producto->empresa_id}/productos",
            $producto->uuid.'-'.Str::random(8).'.'.$archivo->extension(),
            self::DISCO,
        );

        $producto->update(['imagen_path' => $ruta]);

        if ($anterior !== null) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return $producto;
    }

    public function eliminarImagen(Producto $producto): Producto
    {
        if ($producto->imagen_path !== null) {
            Storage::disk(self::DISCO)->delete($producto->imagen_path);
            $producto->update(['imagen_path' => null]);
        }

        return $producto;
    }

    public function rutaImagen(Producto $producto): ?string
    {
        $disco = Storage::disk(self::DISCO);

        return $producto->imagen_path !== null && $disco->exists($producto->imagen_path)
            ? $disco->path($producto->imagen_path)
            : null;
    }

    /** Slug único dentro de la empresa (UNIQUE (empresa_id, slug)). */
    private function slugUnico(Empresa $empresa, string $tabla, string $nombre, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'item';
        $slug = $base;

        for ($n = 2; DB::table($tabla)->where('empresa_id', $empresa->id)->where('slug', $slug)
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
