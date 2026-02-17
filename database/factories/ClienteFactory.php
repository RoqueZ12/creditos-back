<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteFactory extends Factory
{
    public function definition(): array
    {
        $limiteCredito = fake()->randomFloat(2, 1000, 20000);
        $creditoUtilizado = fake()->randomFloat(2, 0, $limiteCredito * 0.7);

        return [
            'codigo_cliente' => 'CLI-' . fake()->unique()->numberBetween(10000, 99999),
            'nombre' => fake()->firstName(),
            'apellido' => fake()->lastName(),
            'dni' => '7' . fake()->unique()->numerify('#######'),
            'telefono' => '9' . fake()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'direccion' => fake()->streetAddress(),
            'ciudad' => fake()->randomElement(['Piura', 'Lima', 'Arequipa', 'Trujillo', 'Chiclayo']),
            'departamento' => fake()->randomElement(['Piura', 'Lima', 'Arequipa', 'La Libertad', 'Lambayeque']),
            'limite_credito' => $limiteCredito,
            'credito_disponible' => $limiteCredito - $creditoUtilizado,
            'total_deuda' => $creditoUtilizado,
            'estado' => fake()->randomElement(['activo', 'activo', 'activo', 'inactivo']), // 75% activo
            'observaciones' => fake()->optional()->sentence(),
        ];
    }

    public function activo(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'activo',
        ]);
    }

    public function bloqueado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => 'bloqueado',
        ]);
    }

    public function sinDeuda(): static
    {
        return $this->state(fn (array $attributes) => [
            'credito_disponible' => $attributes['limite_credito'],
            'total_deuda' => 0,
        ]);
    }
}
