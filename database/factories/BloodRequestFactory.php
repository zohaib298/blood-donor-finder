<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BloodRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'token' => Str::random(20), 'blood_group' => 'B+', 'units' => 2, 'hospital' => 'Sample Hospital', 'city' => 'Lahore', 'area' => 'Gulberg',
            'lat' => 31.5120, 'lng' => 74.3430, 'needed' => 'today', 'confirmed' => [], 'closed' => false,
        ];
    }
}
