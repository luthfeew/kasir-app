<?php

namespace Database\Factories;

use App\Models\Inventaris;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventaris>
 */
class InventarisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'produk_id' => Produk::factory(),
            'transaksi_id' => null,
            'stok' => $this->faker->numberBetween(1, 100),
        ];
    }
}
