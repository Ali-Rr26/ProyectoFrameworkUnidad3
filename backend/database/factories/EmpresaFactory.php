<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Empresa> */
class EmpresaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nombre = 'Cafetería '.fake()->unique()->lastName();

        return [
            'nombre' => $nombre,
            'slug' => Str::slug($nombre).'-'.fake()->unique()->numberBetween(1, 99999),
            'ruc' => fake()->unique()->numerify('09#########01'),
            'email' => fake()->unique()->companyEmail(),
            'telefono' => fake()->numerify('04#######'),
            'direccion' => fake()->streetAddress(),
            'zona_horaria' => 'America/Guayaquil',
            'activa' => true,
        ];
    }

    public function suspendida(): static
    {
        return $this->state(['activa' => false]);
    }
}
