@extends('layouts.app', ['title' => 'Contact '.$donor->name])
@section('content')
@php($bg = \App\Support\BloodGroup::class)
@php($km = $donor->distanceKm($place->lat, $place->lng))
@php($said = $chats->messages($donor))
@php($waiting = $chats->isWaiting($donor->key))
@php($need = $request ? "{$bg::spoken($group)} blood is needed at {$request->hospital}, {$request->area}, ".lcfirst($request->whenLabel()).'.' : "I am looking for {$bg::spoken($group)} blood for a patient near {$place->area}, {$place->city}.")
<div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[19rem_minmax(0,1fr)]">
    <aside class="flex gap-5 lg:block">
        <x-bag-label :group="$donor->blood_group" words class="h-32 w-36 shrink-0 text-5xl lg:h-56 lg:w-full lg:text-8xl" />
        <div class="lg:mt-4">
            <p class="text-lg font-bold">{{ $donor->area }}, {{ $donor->city }}</p>
            <p>{{ $km < 1 ? 'Same area as the patient' : number_format($km, 1).' km from the patient' }}</p>
            <p class="mt-1 text-mute">{{ $donor->last_donated_on ? 'Last gave '.$donor->last_donated_on->diffForHumans(['parts' => 1]) : 'First-time donor' }}. Answers {{ $donor->reply_rate }}% of requests.</p>
            <a href="{{ route('donors', ['group' => $group, 'place' => $place->value()]) }}" class="link mt-2 inline-block">All {{ $bg::spoken($group) }} donors</a>
        </div>
    </aside>
    <div class="max-w-2xl">
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ $said || $shared ? $donor->name : "Contact {$donor->name}" }}</h1>
        <p class="mt-2 text-mute">{{ $first }} is made up, so nobody is contacted and the answers are simulated.</p>

        <div id="chat" data-waiting="{{ $waiting ? 1 : 0 }}" aria-live="polite">
            @if ($shared)
                <section class="mt-6 rounded-[4px] border-2 border-ink bg-group-a p-5">
                    <h2 class="text-lg font-extrabold">{{ $first }} shared their number</h2>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="https://wa.me/?text={{ rawurlencode("[DEMO] Hello {$first}, {$need} Please call me when you leave. This is a test message from a demo app.") }}" target="_blank" rel="noopener" class="btn btn-main">WhatsApp {{ $first }}</a>
                        <details><summary class="btn">Call {{ $first }}</summary><p class="mt-3">There is no one to call: {{ $first }} is a made-up donor. With a real donor this button dials their number.</p></details>
                    </div>
                    <p class="mt-3 text-sm">WhatsApp opens with the message written. In this demo you choose which of your own contacts gets it.</p>
                </section>
            @endif

            @if ($said)
                <div class="mt-6 space-y-3" role="log">
                    @foreach ($said as $m)<p @class(['said', 'said-mine' => $m['mine']])><span class="sr-only">{{ $m['mine'] ? 'You' : $first }}: </span>{{ $m['text'] }}</p>@endforeach
                </div>
                @if ($waiting)<p class="mt-3 text-mute">Sent. {{ $first }} answers in a few seconds. <noscript><a href="{{ url()->current() }}" class="link">Check for an answer</a></noscript></p>
                @elseif (! $shared)<p class="mt-6"><a href="{{ route('donors', ['group' => $group, 'place' => $place->value()]) }}" class="btn btn-main">Contact another donor</a></p>@endif
            @endif

            @if ($chats->canWrite($donor->key))
                <form method="POST" action="{{ route('contact.send', $donor->key) }}" class="mt-6">
                    @csrf
                    <input type="hidden" name="group" value="{{ $group }}"><input type="hidden" name="place" value="{{ $place->value() }}">
                    <label for="message" class="block font-bold">{{ $said ? 'Write again' : 'Your message' }}</label>
                    <textarea id="message" name="message" rows="{{ $said ? 2 : 4 }}" maxlength="300" required class="mt-1.5 w-full rounded-[3px] border-2 border-ink bg-white p-3">{{ old('message', $said ? '' : "Hello {$first}, {$need} Can you come and give blood?") }}</textarea>
                    @error('message')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
                    <button class="btn btn-main mt-3 w-full px-8 text-lg sm:w-auto">Send message</button>
                    @unless ($said || $shared)<p class="mt-3 text-mute">If {{ $first }} agrees, you can call or WhatsApp them from this page.</p>@endunless
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
