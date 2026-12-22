@extends('layouts.app', ['title' => 'My donor card'])
@section('content')
@php($bg = \App\Support\BloodGroup::class)
@php($rested = $donor->last_donated_on ? min(\App\Models\Donor::REST_DAYS, (int) $donor->last_donated_on->diffInDays(today())) : \App\Models\Donor::REST_DAYS)
<div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[22rem_minmax(0,1fr)]">
    <aside class="lg:sticky lg:top-6">
        <div class="bag-label g-{{ $bg::abo($donor->blood_group) }} {{ $bg::isNegative($donor->blood_group) ? 'neg' : '' }} is-card p-5">
            <div class="flex items-start justify-between gap-4">
                <div><p class="text-2xl leading-tight font-black">{{ $donor->name }}</p><p>{{ $donor->area }}, {{ $donor->city }}</p></div>
                <span class="g text-6xl">{{ str_replace('-', '−', $donor->blood_group) }}</span>
            </div>
            <p class="mt-6 font-bold">
                @if ($donor->paused) Paused. Nobody will ask you.
                @elseif ($donor->isReady()) You can give today.
                @else Resting until {{ $donor->readyOn()->format('j F') }}. @endif
            </p>
            <div class="mt-2 h-4 overflow-hidden rounded-[2px] border-2 border-ink bg-white" role="img" aria-label="{{ $rested }} of {{ \App\Models\Donor::REST_DAYS }} rest days done"><div class="h-full bg-ink" style="width: {{ round($rested / \App\Models\Donor::REST_DAYS * 100) }}%"></div></div>
            <p class="mt-3 text-sm">{{ $donor->donations ? $donor->donations.' '.Str::plural('donation', $donor->donations).' so far' : 'No donations yet' }}</p>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($donor->isReady())<form method="POST" action="{{ route('give.donated') }}">@csrf<button class="btn">I gave blood today</button></form>@endif
            @if (! $donor->paused && ! $donor->isReady())<a href="{{ route('give.reminder') }}" class="btn">Add the date to my calendar</a>@endif
            <form method="POST" action="{{ route('give.pause') }}">@csrf<button class="btn">{{ $donor->paused ? 'Start again' : 'Pause' }}</button></form>
        </div>
        <form method="POST" action="{{ route('give.destroy') }}" class="mt-4">@csrf @method('DELETE')<button class="link">Delete my card</button></form>
    </aside>
    <div>
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Who you can help in {{ \App\Support\Areas::reachLabel($donor->city) }}</h1>
        <p class="mt-2 max-w-prose text-mute">Most urgent first. {{ ucfirst($bg::spoken($donor->blood_group)) }} red cells suit {{ Arr::join(array_map([$bg, 'spoken'], $bg::patientsFor($donor->blood_group)), ', ', ' and ') }} patients. These requests are made up.</p>
        <ul class="mt-6 border-t-2 border-ink">
            @forelse ($requests as $r)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-line py-4">
                    <x-bag-label :group="$r->blood_group" class="h-14 w-20 shrink-0 text-[1.6rem]" />
                    <div class="min-w-0 flex-1 basis-52">
                        <p class="font-bold">{{ $r->hospital }}</p>
                        <p class="text-mute"><span @class(['font-bold text-vein' => $r->needed === 'now'])>{{ $r->whenLabel() }}</span>, {{ $r->units }} {{ Str::plural('bag', $r->units) }}, {{ ($km = $r->distanceKm($donor->lat, $donor->lng)) < 1 ? 'in your area' : number_format($km, 1).' km away' }}</p>
                    </div>
                    @if (in_array($r->token, $offers, true))<p class="font-bold">You said you can come</p>
                    @elseif ($donor->isReady())<form method="POST" action="{{ route('give.offer', $r->token) }}">@csrf<button class="btn btn-main">I can come</button></form>@endif
                </li>
            @empty
                <li class="py-5">No open request in {{ \App\Support\Areas::reachLabel($donor->city) }} matches your group right now.</li>
            @endforelse
        </ul>
        @unless ($donor->isReady())<p class="mt-4 text-mute">You can offer again once {{ $donor->paused ? 'you start your card again' : 'your rest is over' }}.</p>@endunless
    </div>
</div>
@endsection
