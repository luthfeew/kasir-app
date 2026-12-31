<?php

namespace Database\Factories;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaksi>
 */
class TransaksiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kode' => 'TRX'.date('ymd').$this->faker->unique()->numerify('####'),
            'status' => 'proses',
            'is_counted' => false,
            'is_lunas' => false,
            'is_hutang' => false,
            'is_refund' => false,
        ];
    }
}
