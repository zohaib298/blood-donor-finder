<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;
use Illuminate\Support\Collection;

/**
 * Who is asked, when, and what they have said so far.
 *
 * The search starts close to the hospital and widens by itself while fewer
 * people than needed (plus one spare) have said yes. In the demo donors'
 * answers are simulated, and everything is worked out from the request and
 * the clock, so the same moment always gives the same picture and nothing
 * has to run in the background.
 */
class Dispatch
{
    /** [seconds after asking, radius in km]. A real service would wait minutes, not seconds. */
    public const WAVES = [[0, 5], [30, 12], [75, 40]];

    private const ARRIVES = [5, 10, 16, 23, 34, 46, 60, 78, 100, 125, 150, 180];

    private const YES = ['I can be there in 30 minutes', 'I can come within the hour', 'I can come after work, around 6', 'On my way as soon as you confirm'];

    private const NO = ['Sorry, I am out of the city', 'I have a fever, I cannot give today', 'I am at work and cannot leave today'];

    /** @var Collection<int, array{donor: Donor, score: int, km: float, at: int, yes: bool, text: string, replied: bool}> */
    public Collection $asked;

    /** @var list<array{at: int, text: string}> */
    public array $log = [];

    public int $radius = 0;

    /** Seconds until the search looks again, or null when it is finished. */
    public ?int $nextAt = null;

    public function __construct(private BloodRequest $request, ?int $now = null)
    {
        $now ??= (int) $request->created_at->diffInSeconds(now(), true);
        $this->asked = collect();
        $size = max(3, $request->units * 2);
        $covered = $this->coveredAt();

        $pool = Donor::listed()->ready()
            ->whereIn('city', Areas::reach($request->city))
            ->whereIn('blood_group', BloodGroup::donorsFor($request->blood_group))->get()
            ->map(fn (Donor $d) => ['donor' => $d, 'km' => $d->distanceKm($request->lat, $request->lng), 'score' => Matcher::score($d, $request->blood_group, $request->lat, $request->lng)])
            ->sortBy([['score', 'desc'], ['km', 'asc']])->values();

        foreach (self::WAVES as $i => [$start, $radius]) {
            $yes = $this->asked->filter(fn ($a) => $a['yes'] && $a['at'] <= $start)->count();
            if (($covered !== null && $covered <= $start) || $yes > $request->units) {
                break;
            }
            if ($start > $now) {
                $this->nextAt = $start;
                break;
            }

            $wave = $pool->filter(fn ($c) => $c['km'] <= $radius)->take($size)->values();
            $pool = $pool->reject(fn ($c) => $wave->contains(fn ($w) => $w['donor']->is($c['donor'])));
            $this->radius = $radius;
            $people = $wave->count().' '.($wave->count() === 1 ? 'donor' : 'donors');
            $this->log[] = ['at' => $start, 'text' => match (true) {
                $wave->isEmpty() => $i ? "Looked up to {$radius} km. No one else can give today." : "No one within {$radius} km can give today.",
                $i === 0 => "Asked the {$people} who match best within {$radius} km",
                default => "Only {$yes} said yes, so we widened to {$radius} km and asked ".$wave->count().' more',
            }];

            foreach ($wave as $n => $c) {
                $at = $start + self::ARRIVES[min($n, count(self::ARRIVES) - 1)];
                $roll = crc32($request->token.$c['donor']->key);
                // The best match always says yes, so a visitor sees the flow work.
                $says = ($i === 0 && $n === 0) || $roll % 100 < $c['donor']->reply_rate * 0.65;
                $texts = $says ? self::YES : self::NO;
                $this->asked->push([...$c, 'at' => $at, 'yes' => $says, 'text' => $texts[$roll % count($texts)], 'replied' => $at <= $now]);
                if ($at <= $now) {
                    $this->log[] = ['at' => $at, 'text' => $c['donor']->name.($says ? ' said yes' : ' cannot come')];
                }
            }
        }

        foreach ($request->confirmed ?? [] as $key => $at) {
            if ($who = $this->asked->first(fn ($a) => $a['donor']->key === $key)) {
                $this->log[] = ['at' => $at, 'text' => "You confirmed {$who['donor']->name}"];
            }
        }
        usort($this->log, fn ($a, $b) => $b['at'] <=> $a['at']);
    }

    /** Answers so far, newest first. */
    public function replies(): Collection
    {
        return $this->asked->where('replied', true)->sortByDesc('at')->values();
    }

    /** True while the page should keep checking for news. */
    public function isActive(): bool
    {
        return $this->coveredAt() === null && ($this->nextAt !== null || $this->asked->contains('replied', false));
    }

    /** One marker per area for the map: how many were asked, said yes, or have not answered. */
    public function mapPoints(): array
    {
        return $this->asked->groupBy(fn ($a) => $a['donor']->city.'|'.$a['donor']->area)->map(fn ($g) => [
            'area' => $g[0]['donor']->area, 'lat' => $g[0]['donor']->lat, 'lng' => $g[0]['donor']->lng, 'n' => $g->count(),
            'yes' => $g->filter(fn ($a) => $a['replied'] && $a['yes'])->count(),
            'waiting' => $g->where('replied', false)->count(),
        ])->values()->all();
    }

    /** Second at which the last needed donor was confirmed. */
    private function coveredAt(): ?int
    {
        $times = array_values($this->request->confirmed ?? []);
        sort($times);

        return $times[$this->request->units - 1] ?? null;
    }
}
