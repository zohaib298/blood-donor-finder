<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Support\Areas;
use App\Support\BloodGroup;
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
            ->whereIn('blood_group', $groups)->nearest($place->lat, $place->lng)->get();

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
        ]);
    }

    /** @return array<string, \Illuminate\Support\Collection<int, Donor>> */
    private function bands($donors, Place $place): array
    {
        $labels = ['Within 3 km', '3 to 8 km', 'More than 8 km'];

        return $donors->groupBy(function (Donor $d) use ($place, $labels) {
            $km = $d->distanceKm($place->lat, $place->lng);
            foreach (self::BANDS as $i => $edge) {
                if ($km < $edge) {
                    return $labels[$i];
                }
            }

            return end($labels);
        })->all();
    }
}
