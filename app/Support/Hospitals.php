<?php

namespace App\Support;

/** Hospital names from OpenStreetMap, each tied to the closest listed area. */
class Hospitals
{
    /** Words that appear in so many names that they identify nothing. */
    private const COMMON = ['hospital', 'medical', 'centre', 'center', 'complex', 'college', 'clinic', 'institute', 'general', 'teaching', 'university', 'international', 'memorial', 'trust', 'the', 'and', 'of', 'for', 'in', 'at', 'dr', 'emergency', 'maternity', 'home', 'health', 'care', 'lahore', 'karachi', 'islamabad', 'rawalpindi', 'peshawar', 'pakistan', 'welfare', 'surgical', 'city', 'free', 'unit', 'block', 'medicine', 'sciences'];

    /** @return list<array{0: string, 1: string, 2: string}> [name, city, area] */
    public static function all(): array
    {
        static $all;

        return $all ??= json_decode(file_get_contents(resource_path('data/hospitals.json')), true);
    }

    /** Names for the autocomplete: those that start with the text first. */
    public static function suggest(string $q, int $limit = 8): array
    {
        $q = strtolower(trim($q));
        if (strlen($q) < 2) {
            return [];
        }
        $hits = array_filter(self::all(), fn ($h) => str_contains(strtolower($h[0]), $q));
        usort($hits, fn ($a, $b) => [stripos($a[0], $q) !== 0, strlen($a[0])] <=> [stripos($b[0], $q) !== 0, strlen($b[0])]);

        return array_slice($hits, 0, $limit);
    }

    /** The hospital a message is talking about, or null when unsure. */
    public static function mentionedIn(string $text, ?string $city = null): ?array
    {
        $words = self::words($text);
        $best = null;
        foreach (self::all() as $h) {
            if ($city && ! in_array($h[1], Areas::reach($city), true)) {
                continue;
            }
            // One or two letters ('A.O.') are too weak to recognise a hospital by.
            $own = array_values(array_unique(array_filter(array_diff(self::words($h[0]), self::COMMON), fn ($w) => strlen($w) > 2)));
            $found = array_intersect($own, $words);
            // At least half of what makes the name unique, including its first word.
            if (! $own || ! $found || (! in_array($own[0], $words, true) && ! self::acronym($own, $found)) || count($found) * 2 < count($own)) {
                continue;
            }
            $score = [count($found) / count($own), count($found), count(array_intersect(self::words($h[0]), $words)), -strlen($h[0])];
            if (! $best || $score > $best[0]) {
                $best = [$score, $h];
            }
        }

        return $best[1] ?? null;
    }

    private static function acronym(array $own, array $found): bool
    {
        return (bool) array_filter($found, fn ($w) => in_array($w, ['pims', 'cmh', 'lrh', 'jpmc', 'siut'], true));
    }

    /** @return list<string> */
    private static function words(string $s): array
    {
        return preg_split('/[^a-z0-9]+/', strtolower($s), -1, PREG_SPLIT_NO_EMPTY);
    }
}
