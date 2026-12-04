<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Categoria> */
class CategoriaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = fake()->unique()->words(2, true);

        return [
            'empresa_id' => Empresa::factory(),
            'nombre' => Str::ucfirst($nombre),
            'slug' => Str::slug($nombre),
            'orden' => fake()->numberBetween(0, 20),
            'activa' => true,
        ];
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }
}
