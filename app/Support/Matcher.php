<?php

namespace App\Support;

use App\Models\Donor;

/**
 * Scores how good a donor is for a patient, out of 100:
 * distance 45, same blood group 30, how often they answer 25.
 */
class Matcher
{
    public static function score(Donor $donor, string $patientGroup, float $lat, float $lng): int
    {
        $near = max(0, 1 - $donor->distanceKm($lat, $lng) / 25);
        $group = $donor->blood_group === $patientGroup ? 1 : 0.4;

        return (int) round(45 * $near + 30 * $group + 25 * $donor->reply_rate / 100);
    }
}
