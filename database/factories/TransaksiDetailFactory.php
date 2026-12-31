<?php

namespace Database\Factories;

use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiDetail>
 */
class TransaksiDetailFactory extends Factory
{
    public function definition(): array
    {
        $jumlah = $this->faker->numberBetween(1, 5);
        $harga = $this->faker->numberBetween(1000, 50000);

        return [
            'transaksi_id' => Transaksi::factory(),
            'produk_id' => null,
            'jumlah_beli' => $jumlah,
            'harga_satuan' => $harga,
            'harga_total' => $harga * $jumlah,
            'jumlah_refund' => 0,
        ];
    }
}
