<?php

namespace Database\Factories;

use App\Models\Sesi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sesi>
 */
class SesiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => 'mulai',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->endOfDay(),
            'saldo_awal' => 100000,
        ];
    }
}
