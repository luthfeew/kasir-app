<?php

namespace Database\Factories;

use App\Models\Kas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kas>
 */
class KasFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama_transaksi' => 'Kas '.$this->faker->word(),
            'nominal' => $this->faker->numberBetween(1000, 100000),
            'jenis' => $this->faker->randomElement(['masuk', 'keluar']),
            'catatan' => null,
        ];
    }
}
