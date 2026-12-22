<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use App\Support\BloodGroup;
use App\Support\Place;
use App\Support\Replies;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BloodRequestController extends Controller
{
    public function __construct(private Visitor $visitor) {}

    public function create(Request $http): View
    {
        return view('ask', [
            'group' => in_array($http->query('group'), BloodGroup::ALL, true) ? $http->query('group') : null,
            'place' => Place::parse($http->query('place')),
        ]);
    }

    public function store(Request $http): RedirectResponse
    {
        $data = $http->validate([
            'group' => ['required', Rule::in(BloodGroup::ALL)],
            'place' => ['required', Place::rule()],
            'hospital' => ['required', 'string', 'max:100'],
            'units' => ['required', 'integer', 'between:1,6'],
            'needed' => ['required', Rule::in(array_keys(BloodRequest::WHEN))],
        ], ['units.between' => 'Ask for 1 to 6 bags at a time.', 'hospital.required' => 'Donors need to know which hospital to go to.']);

        $this->visitor->request = BloodRequest::create([
            'token' => Str::random(20),
            'visitor' => $this->visitor->id,
            'blood_group' => $data['group'],
            'units' => $data['units'],
            'hospital' => $data['hospital'],
            'needed' => $data['needed'],
            'confirmed' => [],
            'closed' => false,
            'created_at' => now(),
            ...Place::parse($data['place'])->toColumns(),
        ]);
        $this->visitor->remember();

        return to_route('ask.show', $this->visitor->request);
    }

    public function show(string $token): View
    {
        return view('request', $this->state($token));
    }

    /** The part of the page that changes while answers come in. */
    public function replies(string $token): View
    {
        return view('partials.replies', $this->state($token));
    }

    public function confirm(Request $http, string $token): RedirectResponse
    {
        ['request' => $request, 'replies' => $replies] = $this->state($token);
        $reply = $replies->first(fn ($r) => $r['yes'] && $r['donor']->key === $http->input('donor'));
        abort_unless($reply, 422, 'That donor has not offered to come.');

        $confirmed = $request->confirmed ?? [];
        if ($request->unitsLeft() > 0 && ! in_array($reply['donor']->key, $confirmed, true)) {
            $request->update(['confirmed' => [...$confirmed, $reply['donor']->key]]);
            $this->visitor->remember();
        }

        return to_route('ask.show', $request);
    }

    public function close(string $token): RedirectResponse
    {
        $request = $this->mine($token);
        $this->visitor->request = null;
        $this->visitor->remember();
        $request->delete();

        return to_route('home')->with('status', 'Your request is closed. Donors will not be asked again.');
    }

    private function mine(string $token): BloodRequest
    {
        $request = $this->visitor->request;
        abort_unless($request && $request->token === $token, 404);

        return $request;
    }

    private function state(string $token): array
    {
        $request = $this->mine($token);
        $asked = Replies::asked($request);

        return ['request' => $request, 'asked' => $asked, 'replies' => Replies::until($request, $asked)];
    }
}
