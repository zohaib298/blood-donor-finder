<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/** A neighbourhood as it travels in forms and links: "Lahore|Gulberg". */
final class Place
{
    private function __construct(
        public readonly string $city,
        public readonly string $area,
        public readonly float $lat,
        public readonly float $lng,
    ) {}

    public static function parse(?string $value): ?self
    {
        [$city, $area] = [...explode('|', (string) $value, 2), ''];
        $point = Areas::point($city, $area);

        return $point ? new self($city, $area, ...$point) : null;
    }

    public static function rule(): \Illuminate\Validation\Rules\In
    {
        $all = [];
        foreach (Areas::cities() as $city) {
            foreach (array_keys(Areas::in($city)) as $area) {
                $all[] = "{$city}|{$area}";
            }
        }

        return Rule::in($all);
    }

    public function value(): string
    {
        return "{$this->city}|{$this->area}";
    }

    public function toColumns(): array
    {
        return ['city' => $this->city, 'area' => $this->area, 'lat' => $this->lat, 'lng' => $this->lng];
    }
}
