<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;
use Illuminate\Support\Collection;

/**
 * Stands in for real people in the demo: works out which of the asked donors
 * has answered by now, and what they said. It is a pure function of the
 * request and the clock, so nothing has to run in the background.
 */
class Replies
{
    /** Seconds after asking at which each answer arrives. */
    private const ARRIVES = [5, 11, 18, 27, 38, 52, 70, 95, 125, 160, 200, 250];

    private const YES = ['I can be there in 30 minutes', 'I can come within the hour', 'I can come after work, around 6', 'On my way as soon as you confirm'];

    private const NO = ['Sorry, I am out of the city', 'I have a fever, I cannot give today'];

    /** Donors asked: up to three per bag, same group first, nearest first. */
    public static function asked(BloodRequest $r): Collection
    {
        $limit = min(12, $r->units * 3);
        $groups = BloodGroup::donorsFor($r->blood_group);
        $nearest = fn ($q) => $q->listed()->ready()->whereIn('city', Areas::reach($r->city))->nearest($r->lat, $r->lng);

        $same = $nearest(Donor::where('blood_group', $groups[0]))->limit($limit)->get();
        $rest = $same->count() < $limit
            ? $nearest(Donor::whereIn('blood_group', array_slice($groups, 1)))->limit($limit - $same->count())->get()
            : collect();

        return $same->concat($rest);
    }

    /** @return Collection<int, array{donor: Donor, yes: bool, text: string, seconds: int}> newest last */
    public static function until(BloodRequest $r, Collection $asked, ?int $seconds = null): Collection
    {
        $seconds ??= (int) $r->created_at->diffInSeconds(now(), true);

        return $asked->values()->map(function (Donor $d, int $i) use ($r) {
            $roll = crc32($r->token.$d->key);
            // The first two always say yes so a visitor sees the flow work.
            $yes = $i < 2 || $roll % 4 !== 0;
            $texts = $yes ? self::YES : self::NO;

            return ['donor' => $d, 'yes' => $yes, 'text' => $texts[$roll % count($texts)], 'seconds' => self::ARRIVES[$i]];
        })->filter(fn ($reply) => $reply['seconds'] <= $seconds)->values();
    }
}
