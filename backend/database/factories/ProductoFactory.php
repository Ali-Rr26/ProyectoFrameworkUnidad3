<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * La empresa del producto se toma de su categoría (la FK compuesta lo exige).
 *
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = fake()->unique()->words(3, true);

        return [
            'categoria_id' => Categoria::factory(),
            'empresa_id' => fn (array $atributos): int => Categoria::query()->withoutGlobalScopes()->findOrFail($atributos['categoria_id'])->empresa_id,
            'nombre' => Str::ucfirst($nombre),
            'slug' => Str::slug($nombre),
            'descripcion' => fake()->sentence(),
            'precio' => fake()->randomFloat(2, 1, 20),
            'stock' => null,
            'disponible' => true,
        ];
    }

    public function conStock(int $stock): static
    {
        return $this->state(['stock' => $stock]);
    }

    public function agotado(): static
    {
        return $this->state(['disponible' => false]);
    }
}
