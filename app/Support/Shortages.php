<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;

/** Where open requests will outrun the donors who can give today. */
class Shortages
{
    /** Donors to ask for each bag: roughly how many it takes for one to turn up. */
    public const PER_BAG = 3;

    /** @return list<array{region: string, cells: array<string, array{bags: int, same: int, ready: int, status: string}>}> */
    public static function table(): array
    {
        $donors = Donor::listed()->ready()->selectRaw('city, blood_group, count(*) as n')->groupBy('city', 'blood_group')->get();
        $needs = BloodRequest::listed()->open()->selectRaw('city, blood_group, sum(units) as n')->groupBy('city', 'blood_group')->get();
        $sum = fn ($rows, array $cities, array $groups) => (int) $rows->whereIn('city', $cities)->whereIn('blood_group', $groups)->sum('n');

        $rows = [];
        foreach ([['Islamabad', 'Rawalpindi'], ['Lahore'], ['Karachi'], ['Peshawar']] as $cities) {
            $cells = [];
            foreach (BloodGroup::ALL as $g) {
                $bags = $sum($needs, $cities, [$g]);
                $ready = $sum($donors, $cities, BloodGroup::donorsFor($g));
                $wanted = max(1, $bags) * self::PER_BAG;
                $cells[$g] = [
                    'bags' => $bags,
                    'same' => $sum($donors, $cities, [$g]),
                    'ready' => $ready,
                    'status' => $ready < $wanted ? 'short' : ($ready < $wanted * 2 ? 'tight' : 'enough'),
                ];
            }
            $rows[] = ['region' => implode(' and ', $cities), 'cells' => $cells];
        }

        return $rows;
    }

    /** Donors finishing their rest in each of the coming weeks. @return list<array{from: \Carbon\CarbonInterface, n: int}> */
    public static function returning(int $weeks = 12): array
    {
        $dates = Donor::listed()->resting()->pluck('last_donated_on')->map(fn ($d) => $d->copy()->addDays(Donor::REST_DAYS));

        return array_map(fn ($w) => [
            'from' => $from = today()->addWeeks($w)->addDay(),
            'n' => $dates->filter(fn ($d) => $d->betweenIncluded($from, $from->copy()->addDays(6)))->count(),
        ], range(0, $weeks - 1));
    }
}
