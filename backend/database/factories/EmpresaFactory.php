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

    /** Configuración y horario por defecto (08:00–19:00 todos los días), como el alta real. */
    public function conHorario(string $apertura = '08:00', string $cierre = '19:00'): static
    {
        return $this->afterCreating(function (Empresa $empresa) use ($apertura, $cierre): void {
            $empresa->configuracion()->create();
            $empresa->horarios()->createMany(array_map(
                fn (int $dia): array => ['dia_semana' => $dia, 'apertura' => $apertura, 'cierre' => $cierre],
                range(1, 7),
            ));
        });
    }

    public function suspendida(): static
    {
        return $this->state(['activa' => false]);
    }
}
