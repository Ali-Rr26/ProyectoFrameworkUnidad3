<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo y mesas ficticios para las empresas de demostración. Idempotente: se
 * identifica cada registro por (empresa, slug) o (empresa, número).
 */
class CatalogoDemoSeeder extends Seeder
{
    /** @var array<string, array<string, list<array{0: string, 1: string, 2: int|null}>>> categoría → [nombre, precio, stock] */
    private const CATALOGOS = [
        'cafe-aroma' => [
            'Bebidas calientes' => [['Café americano', '1.75', null], ['Capuchino', '2.50', null], ['Chocolate caliente', '2.25', null]],
            'Postres' => [['Torta de chocolate', '3.00', 12], ['Cheesecake de maracuyá', '3.50', 8]],
            'Sánduches' => [['Sánduche de pollo', '4.25', 20], ['Bolón de verde mixto', '3.75', 15]],
        ],
        'esquina-del-te' => [
            'Tés' => [['Té verde', '1.50', null], ['Té chai con leche', '2.75', null]],
            'Bebidas frías' => [['Limonada de hierbaluisa', '2.00', null], ['Té helado de durazno', '2.25', null]],
            'Panadería' => [['Pan de yuca', '0.60', 40], ['Humita', '1.50', 25], ['Empanada de viento', '1.25', 30]],
        ],
    ];

    /** @var list<array{0: int, 1: int, 2: string}> número, capacidad, zona */
    private const MESAS = [[1, 2, 'Salón'], [2, 2, 'Salón'], [3, 4, 'Salón'], [4, 4, 'Salón'], [5, 6, 'Salón'], [6, 4, 'Terraza'], [7, 8, 'Terraza']];

    public function run(): void
    {
        foreach (self::CATALOGOS as $slugEmpresa => $categorias) {
            $empresa = Empresa::query()->where('slug', $slugEmpresa)->first();

            if ($empresa === null) {
                continue;
            }

            $orden = 0;
            foreach ($categorias as $nombreCategoria => $productos) {
                $categoria = $empresa->categorias()->updateOrCreate(
                    ['slug' => Str::slug($nombreCategoria)],
                    ['nombre' => $nombreCategoria, 'orden' => $orden++, 'activa' => true],
                );

                foreach ($productos as [$nombre, $precio, $stock]) {
                    $empresa->productos()->firstOrCreate(['slug' => Str::slug($nombre)], [
                        'categoria_id' => $categoria->id,
                        'nombre' => $nombre,
                        'precio' => $precio,
                        'stock' => $stock,
                    ]);
                }
            }

            foreach (self::MESAS as [$numero, $capacidad, $zona]) {
                $empresa->mesas()->firstOrCreate(['numero' => $numero], ['capacidad' => $capacidad, 'zona' => $zona]);
            }
        }
    }
}
