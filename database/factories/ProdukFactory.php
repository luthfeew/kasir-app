<?php

namespace Database\Factories;

use App\Models\Produk;
use App\Models\ProdukKategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produk>
 */
class ProdukFactory extends Factory
{
    public function definition(): array
    {
        $harga = $this->faker->numberBetween(1000, 100000);

        return [
            'produk_kategori_id' => ProdukKategori::factory(),
            'nama' => $this->faker->unique()->word(),
            'sku' => $this->faker->unique()->numerify('SKU-#####'),
            'harga_beli' => $harga,
            'harga_jual' => $harga + (int) ($harga * 0.1),
            'harga_pelanggan' => $harga + (int) ($harga * 0.05),
            'satuan' => 'pcs',
        ];
    }
}
