<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Support\BloodGroup;
use App\Support\Chats;
use App\Support\Dispatch;
use App\Support\Place;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(private Visitor $visitor, private Chats $chats) {}

    public function index(): View
    {
        $donors = Donor::listed()->whereIn('key', $this->chats->keys())->get()->keyBy('key');

        return view('messages', ['donors' => collect($this->chats->keys())->map(fn ($k) => $donors->get($k))->filter()]);
    }

    public function show(Request $http, string $key): View
    {
        return view('contact', $this->state($http, $key));
    }

    public function send(Request $http, string $key): RedirectResponse
    {
        ['donor' => $donor, 'group' => $group, 'place' => $place] = $this->state($http, $key);
        $text = $http->validate(['message' => ['required', 'string', 'max:300']], [
            'message.required' => 'Write a message first.', 'message.max' => 'Keep the message under 300 characters.',
        ])['message'];

        if ($this->chats->canWrite($key)) {
            $this->chats->send($donor, $group, $place, $text, $this->agrees($donor));
        }

        return to_route('contact', $donor->key);
    }

    /**
     * The conversation remembers which patient it is about. Before it starts,
     * that comes from the visitor's request or from the list they were looking at.
     */
    private function state(Request $http, string $key): array
    {
        $donor = Donor::listed()->where('key', $key)->firstOrFail();
        $request = $this->visitor->request;
        $confirmed = isset($request?->confirmed[$key]);
        $group = $this->chats->group($key) ?? ($confirmed ? $request->blood_group : $http->input('group'));
        $place = $this->chats->place($key) ?? Place::parse($confirmed ? "{$request->city}|{$request->area}" : $http->input('place'));
        abort_unless($place && in_array($group, BloodGroup::ALL, true) && BloodGroup::canGive($donor->blood_group, $group), 404);
        abort_unless($this->chats->has($key) || $confirmed || $donor->isReady(), 404);

        return [
            'donor' => $donor, 'group' => $group, 'place' => $place, 'first' => str($donor->name)->before(' '),
            // Name the hospital only when the visitor's request is about this same patient.
            'request' => $request && $request->blood_group === $group && $request->city === $place->city ? $request : null,
            'shared' => $confirmed || $this->chats->agreed($key),
        ];
    }

    /** Made-up donors: the first one written to always agrees, so a visitor sees the whole flow. */
    private function agrees(Donor $donor): bool
    {
        if ($this->visitor->request && $asked = (new Dispatch($this->visitor->request))->asked->first(fn ($a) => $a['donor']->is($donor))) {
            return $asked['yes'];
        }

        return $this->chats->isEmpty() || crc32($this->visitor->id.$donor->key) % 100 < $donor->reply_rate * 0.8;
    }
}
