<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Models\Mesa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mesa> */
class MesaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'numero' => fake()->unique()->numberBetween(1, 999),
            'capacidad' => fake()->randomElement([2, 4, 6]),
            'zona' => fake()->randomElement(['Salón', 'Terraza']),
            'activa' => true,
        ];
    }
}
