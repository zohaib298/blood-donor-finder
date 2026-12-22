<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DonorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => Str::random(20), 'name' => 'Test D.', 'blood_group' => 'B+', 'city' => 'Lahore', 'area' => 'Gulberg',
            'lat' => 31.5120, 'lng' => 74.3430, 'last_donated_on' => null, 'donations' => 0, 'reply_rate' => 100, 'paused' => false,
        ];
    }
}
