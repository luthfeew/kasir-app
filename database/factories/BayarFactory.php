<?php

namespace Database\Factories;

use App\Models\Bayar;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bayar>
 */
class BayarFactory extends Factory
{
    public function definition(): array
    {
        $total = $this->faker->numberBetween(5000, 100000);

        return [
            'transaksi_id' => Transaksi::factory(),
            'harga_total' => $total,
            'bayar' => $total,
            'kembalian' => 0,
            'hutang' => 0,
            'is_refund' => false,
        ];
    }
}
