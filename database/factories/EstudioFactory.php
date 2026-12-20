<?php

namespace Database\Factories;

use App\Models\Estudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estudio>
 */
class EstudioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->company(),
            'slug' => fake()->unique()->slug(3),
            'activo' => true,
        ];
    }
}
