<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donor;
use App\Support\Areas;
use App\Support\BloodGroup;
use App\Support\Hospitals;
use App\Support\Matcher;
use App\Support\MessageReader;
use App\Support\Place;
use App\Support\Shortages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Read-only API. Donors are returned without names. */
class BloodApiController extends Controller
{
    private const NOTE = 'Demo data: every donor and request is made up.';

    public function donors(Request $http): JsonResponse
    {
        $in = $http->validate([
            'group' => ['required', Rule::in(BloodGroup::ALL)],
            'place' => ['required', Place::rule()],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);
        $p = Place::parse($in['place']);
        $donors = Donor::listed()->ready()->whereIn('city', Areas::reach($p->city))->whereIn('blood_group', BloodGroup::donorsFor($in['group']))->get()
            ->map(fn (Donor $d) => [
                'blood_group' => $d->blood_group, 'same_group' => $d->blood_group === $in['group'], 'area' => $d->area, 'city' => $d->city,
                'distance_km' => round($d->distanceKm($p->lat, $p->lng), 1), 'match' => Matcher::score($d, $in['group'], $p->lat, $p->lng),
                'last_donated_on' => $d->last_donated_on?->toDateString(),
            ])->sortBy([['match', 'desc'], ['distance_km', 'asc']])->values();

        return response()->json(['note' => self::NOTE, 'total' => $donors->count(), 'data' => $donors->take((int) ($in['limit'] ?? 10))]);
    }

    public function compatibility(string $group): JsonResponse
    {
        abort_unless(in_array($group, BloodGroup::ALL, true), 404, 'Unknown blood group.');

        return response()->json(['blood_group' => $group, 'can_receive_from' => BloodGroup::donorsFor($group), 'can_give_to' => BloodGroup::patientsFor($group), 'applies_to' => 'red cells']);
    }

    public function shortages(): JsonResponse
    {
        return response()->json(['note' => self::NOTE, 'donors_wanted_per_bag' => Shortages::PER_BAG, 'data' => Shortages::table()]);
    }

    public function read(Request $http): JsonResponse
    {
        return response()->json(MessageReader::read($http->validate(['message' => ['required', 'string', 'max:1500']])['message']));
    }

    public function hospitals(Request $http): JsonResponse
    {
        return response()->json(array_map(fn ($h) => ['name' => $h[0], 'place' => "{$h[1]}|{$h[2]}", 'label' => "{$h[2]}, {$h[1]}"], Hospitals::suggest((string) $http->query('q'))));
    }
}
