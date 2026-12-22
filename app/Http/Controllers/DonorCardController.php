<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Areas;
use App\Support\BloodGroup;
use App\Support\Place;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonorCardController extends Controller
{
    public function __construct(private Visitor $visitor) {}

    public function show(): View
    {
        $donor = $this->visitor->donor;
        if (! $donor) {
            return view('give');
        }

        $requests = BloodRequest::listed()->open()->whereIn('city', Areas::reach($donor->city))
            ->whereIn('blood_group', BloodGroup::patientsFor($donor->blood_group))->get()
            ->sortBy(fn (BloodRequest $r) => [BloodRequest::WHEN[$r->needed][1], $r->distanceKm($donor->lat, $donor->lng)])->values();

        return view('card', ['donor' => $donor, 'requests' => $requests, 'offers' => $this->visitor->offers]);
    }

    public function store(Request $http): RedirectResponse
    {
        $data = $http->validate([
            'name' => ['required', 'string', 'max:40'],
            'group' => ['required', Rule::in(BloodGroup::ALL)],
            'place' => ['required', Place::rule()],
            'last_donated_on' => ['nullable', 'date', 'before_or_equal:today', 'after:-60 years'],
            'fit' => ['accepted'],
        ], ['fit.accepted' => 'You need to be 18 to 65, weigh at least 50 kg and feel well to give blood.', 'name.required' => 'Enter a first name.']);

        $this->visitor->donor = Donor::create([
            'key' => Str::random(20),
            'visitor' => $this->visitor->id,
            'name' => $data['name'],
            'blood_group' => $data['group'],
            'last_donated_on' => $data['last_donated_on'] ?? null,
            'donations' => empty($data['last_donated_on']) ? 0 : 1,
            'paused' => false,
            ...Place::parse($data['place'])->toColumns(),
        ]);
        $this->visitor->offers = [];
        $this->visitor->remember();

        return to_route('give');
    }

    public function offer(string $token): RedirectResponse
    {
        $donor = $this->donor();
        $request = BloodRequest::listed()->open()->where('token', $token)->firstOrFail();
        abort_unless($donor->isReady() && $donor->canHelp($request), 422, 'You cannot give for this request.');

        $this->visitor->offers = array_values(array_unique([...$this->visitor->offers, $token]));
        $this->visitor->remember();

        return to_route('give')->with('status', "{$request->hospital} knows you can come.");
    }

    public function donated(): RedirectResponse
    {
        $donor = $this->donor();
        abort_unless($donor->isReady(), 422, 'You are still in your rest period.');
        $donor->update(['last_donated_on' => today(), 'donations' => $donor->donations + 1]);
        $this->visitor->offers = [];
        $this->visitor->remember();

        return to_route('give')->with('status', 'Saved. Nobody will ask you again until you are ready.');
    }

    /** A calendar file for the day this donor can give again. */
    public function reminder(): \Illuminate\Http\Response
    {
        $day = $this->donor()->readyOn();
        abort_unless($day && $day->isFuture(), 404);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Blood Donor Finder demo//EN', 'BEGIN:VEVENT',
            'UID:'.$this->donor()->key.'@blood-donor-finder', 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$day->format('Ymd'), 'DTEND;VALUE=DATE:'.$day->copy()->addDay()->format('Ymd'),
            'SUMMARY:You can give blood again', 'DESCRIPTION:Your 12-week rest is over. The blood bank will check you before you give.',
            'END:VEVENT', 'END:VCALENDAR', ''];

        return response(implode("\r\n", $lines), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'attachment; filename="give-blood-again.ics"']);
    }

    public function pause(): RedirectResponse
    {
        $donor = $this->donor();
        $donor->update(['paused' => ! $donor->paused]);
        $this->visitor->remember();

        return to_route('give');
    }

    public function destroy(): RedirectResponse
    {
        $this->donor()->delete();
        $this->visitor->donor = null;
        $this->visitor->offers = [];
        $this->visitor->remember();

        return to_route('home')->with('status', 'Your donor card is deleted.');
    }

    private function donor(): Donor
    {
        return $this->visitor->donor ?? abort(404);
    }
}
