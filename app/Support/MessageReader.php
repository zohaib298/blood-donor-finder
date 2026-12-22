<?php

namespace App\Support;

/**
 * Reads the kind of blood request people forward on WhatsApp and pulls out
 * what the form needs. Plain rules, no AI service: it is instant, free, and
 * never guesses. Anything it is unsure about is reported as missing.
 */
class MessageReader
{
    private const NUMBERS = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'ek' => 1, 'aik' => 1, 'do' => 2, 'teen' => 3, 'char' => 4, 'chaar' => 4, 'panch' => 5];

    /** @return array{group: ?string, units: ?int, hospital: ?string, place: ?string, needed: ?string} */
    public static function read(string $text): array
    {
        $text = str_replace(['−', '–', '—', '＋'], ['-', '-', '-', '+'], $text);
        $city = self::city($text);
        $area = self::area($text, $city);
        $hospital = Hospitals::mentionedIn($text, $city ?? $area[0] ?? null);
        $place = $hospital ? [$hospital[1], $hospital[2]] : $area;

        return [
            'group' => self::group($text),
            'units' => self::units($text),
            'hospital' => $hospital[0] ?? null,
            'place' => $place ? implode('|', $place) : null,
            'needed' => self::needed($text),
        ];
    }

    private static function group(string $text): ?string
    {
        $patterns = [
            // "B positive", "o -ve", "AB neg"
            '/(?<![a-z0-9])(ab|a|b|o|0)\s*-?\s*(positive|negative|pos|neg|\+\s?ve|-\s?ve|ve\s?\+|ve\s?-)(?![a-z])/i',
            // "B+", "ab-"
            '/(?<![a-z0-9])(ab|a|b|o|0)([+-])(?![a-z0-9])/i',
            // "B +" only in capitals, so that "a - b" in a sentence is left alone
            '/(?<![A-Za-z0-9])(AB|A|B|O)\s([+-])(?![A-Za-z0-9])/',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                $negative = str_contains($m[2], '-') || stripos($m[2], 'neg') === 0;

                return str_replace('0', 'O', strtoupper($m[1])).($negative ? '-' : '+');
            }
        }

        return null;
    }

    private static function units(string $text): ?int
    {
        $words = implode('|', array_keys(self::NUMBERS));
        $things = '(?:units?|bags?|bottles?|botals?|botalein|botlen|pints?|donors?)';
        if (preg_match("/(?<![\\d-])(\\d{1,2}|{$words})\\s*(?:x\\s*)?(?:more\\s+)?{$things}\\b/i", $text, $m)
            || preg_match("/\\b{$things}\\s*(?:needed|required)?\\s*[:=]\\s*(\\d{1,2})\\b/i", $text, $m)) {
            $n = is_numeric($m[1]) ? (int) $m[1] : self::NUMBERS[strtolower($m[1])];

            return $n >= 1 ? min(6, $n) : null;
        }

        return null;
    }

    private static function needed(string $text): ?string
    {
        // A named day beats "urgent": people write "urgent, needed tomorrow".
        return match (true) {
            (bool) preg_match('/\b(tomorrow|kal|tmrw)\b/i', $text) => 'tomorrow',
            (bool) preg_match('/\b(this week|next week|is hafte|within a week|in \d+ days)\b/i', $text) => 'week',
            (bool) preg_match('/\b(right now|immediately|immediate|asap|abhi|foran|fori|emergency)\b/i', $text) => 'now',
            (bool) preg_match('/\b(today|tonight|aaj)\b/i', $text) => 'today',
            (bool) preg_match('/\b(urgent|urgently)\b/i', $text) => 'now',
            default => null,
        };
    }

    private static function city(string $text): ?string
    {
        $names = ['pindi' => 'Rawalpindi', 'rwp' => 'Rawalpindi', 'isb' => 'Islamabad', 'lhr' => 'Lahore', 'khi' => 'Karachi'];
        foreach (Areas::cities() as $c) {
            $names[strtolower($c)] = $c;
        }

        return preg_match('/\b('.implode('|', array_keys($names)).')\b/i', $text, $m) ? $names[strtolower($m[1])] : null;
    }

    /** @return array{0: string, 1: string}|null */
    private static function area(string $text, ?string $city): ?array
    {
        $best = null;
        foreach ($city ? Areas::reach($city) : Areas::cities() as $c) {
            foreach (array_keys(Areas::in($c)) as $area) {
                // "F-7", "F7" and "f 7" are the same sector.
                $pattern = str_replace(['\\-', ' '], ['[\\s-]?', '[\\s-]+'], preg_quote($area, '/'));
                if (preg_match('/(?<![a-z0-9])'.$pattern.'(?![a-z0-9])/i', $text) && strlen($area) > strlen($best[1] ?? '')) {
                    $best = [$c, $area];
                }
            }
        }

        return $best;
    }
}
