<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Support\Areas;
use App\Support\BloodGroup;
use App\Support\Matcher;
use App\Support\Place;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonorSearchController extends Controller
{
    /** Upper edge of each distance band, in km. */
    private const BANDS = [3, 8, 100];

    public function home(): View
    {
        return view('home');
    }

    public function index(Request $http): View
    {
        $input = $http->validate([
            'group' => ['required', Rule::in(BloodGroup::ALL)],
            'place' => ['required', Place::rule()],
        ], ['group.required' => 'Choose the blood group that is needed.', 'place.required' => 'Choose where the patient is.']);

        $group = $input['group'];
        $place = Place::parse($input['place']);
        $others = array_slice(BloodGroup::donorsFor($group), 1);
        $ready = fn (array $groups) => Donor::listed()->ready()->whereIn('city', Areas::reach($place->city))
            ->whereIn('blood_group', $groups)->get()
            ->each(fn (Donor $d) => $d->score = Matcher::score($d, $group, $place->lat, $place->lng))
            ->sortByDesc('score')->values();

        $same = $ready([$group]);
        $resting = Donor::listed()->resting()->whereIn('city', Areas::reach($place->city))->where('blood_group', $group)->orderBy('last_donated_on')->get();

        return view('donors', [
            'group' => $group,
            'place' => $place,
            'bands' => $this->bands($same, $place),
            'same' => $same,
            'others' => $others ? $ready($others)->take(12) : collect(),
            'otherGroups' => $others,
            'resting' => $resting,
            'points' => $same->groupBy(fn (Donor $d) => "{$d->city}|{$d->area}")->map(fn ($g) => ['area' => $g[0]->area, 'lat' => $g[0]->lat, 'lng' => $g[0]->lng, 'n' => $g->count()])->values(),
        ]);
    }

    /** @return array<string, \Illuminate\Support\Collection<int, Donor>> */
    private function bands($donors, Place $place): array
    {
        $labels = ['Within 3 km', '3 to 8 km', 'More than 8 km'];

        return $donors->sortBy(fn (Donor $d) => $d->distanceKm($place->lat, $place->lng))->groupBy(function (Donor $d) use ($place, $labels) {
            $km = $d->distanceKm($place->lat, $place->lng);
            foreach (self::BANDS as $i => $edge) {
                if ($km < $edge) {
                    return $labels[$i];
                }
            }

            return end($labels);
        })->map(fn ($g) => $g->sortByDesc('score')->values())->all();
    }
}
