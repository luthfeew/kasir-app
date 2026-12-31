<?php

namespace Database\Factories;

use App\Models\ProdukKategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProdukKategori>
 */
class ProdukKategoriFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => $this->faker->unique()->word(),
            'urutan' => $this->faker->unique()->numberBetween(1, 100),
        ];
    }
}
