<?php

namespace Database\Factories;

use App\Models\Produk;
use App\Models\ProdukGrosir;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProdukGrosir>
 */
class ProdukGrosirFactory extends Factory
{
    public function definition(): array
    {
        return [
            'produk_id' => Produk::factory(),
            'minimal' => $this->faker->numberBetween(2, 20),
            'harga_grosir' => $this->faker->numberBetween(1000, 50000),
        ];
    }
}
