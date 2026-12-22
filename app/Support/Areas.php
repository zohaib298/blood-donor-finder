<?php

namespace App\Support;

/**
 * Cities and the neighbourhoods people pick from. Donors are placed by
 * neighbourhood only: the app never stores anyone's exact position.
 */
class Areas
{
    /** @return list<string> */
    public static function cities(): array
    {
        return array_keys(config('areas'));
    }

    /** Cities close enough to share donors. @return list<string> */
    public static function reach(string $city): array
    {
        $twin = ['Islamabad' => 'Rawalpindi', 'Rawalpindi' => 'Islamabad'];

        return isset($twin[$city]) ? [$city, $twin[$city]] : [$city];
    }

    /** "Lahore", "Islamabad and Rawalpindi" */
    public static function reachLabel(string $city): string
    {
        return implode(' and ', self::reach($city));
    }

    /** @return array<string, array{0: float, 1: float}> */
    public static function in(string $city): array
    {
        return config("areas.{$city}", []);
    }

    /** @return array{0: float, 1: float}|null */
    public static function point(string $city, string $area): ?array
    {
        return self::in($city)[$area] ?? null;
    }

    /** Great-circle distance. */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
