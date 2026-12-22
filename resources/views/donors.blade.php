@extends('layouts.app', ['title' => \App\Support\BloodGroup::spoken($group).' donors near '.$place->area])
@section('content')
@php($bg = \App\Support\BloodGroup::class)
<div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[19rem_minmax(0,1fr)]">
    <aside class="flex gap-5 lg:sticky lg:top-6 lg:block">
        <x-bag-label :group="$group" words class="h-32 w-36 shrink-0 text-5xl lg:h-56 lg:w-full lg:text-8xl" />
        <div>
            <p class="text-lg lg:mt-4"><strong>{{ $same->count() }} {{ Str::plural('donor', $same->count()) }}</strong> with the same group can give today in {{ \App\Support\Areas::reachLabel($place->city) }}.</p>
            <a href="{{ route('home') }}" class="link mt-2 inline-block">Change group or area</a>
        </div>
    </aside>
    <div>
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ ucfirst($bg::spoken($group)) }} donors near {{ $place->area }}</h1>
        <p class="mt-2 max-w-prose text-mute">Ask them all at once, or contact one donor yourself. A donor’s phone number appears only after they agree to help.</p>
        <a href="{{ route('ask', ['group' => $group, 'place' => $place->value()]) }}" class="btn btn-main mt-5 w-full px-8 text-lg sm:w-auto">Ask the best matches</a>

        @if ($same->isNotEmpty())
            <div class="mt-6 h-72 rounded-[4px] overflow-hidden border-2 border-ink bg-wash" data-map data-here="{{ json_encode([$place->lat, $place->lng, $place->area]) }}" data-points="{{ json_encode($points) }}" role="img" aria-label="Map of areas with {{ $bg::spoken($group) }} donors"></div>
            <p class="mt-2 text-sm text-mute">Each square is an area and how many donors can give there today.</p>
        @endif

        @forelse ($bands as $label => $donors)
            <section class="mt-7">
                <h2 class="flex items-baseline justify-between border-b-2 border-ink pb-1.5 text-lg font-extrabold">{{ $label }} <span class="font-normal text-mute tabular-nums">{{ $donors->count() }}</span></h2>
                <ul class="grid sm:grid-cols-2 sm:gap-x-10">
                    @foreach ($donors as $d)<x-donor-row :donor="$d" :place="$place" :group="$group" @class(['more' => $loop->index >= 8]) />@endforeach
                </ul>
                @if ($donors->count() > 8)<button type="button" data-more class="link mt-3" hidden>Show all {{ $donors->count() }}</button>@endif
            </section>
        @empty
            <div class="mt-7 rounded-[4px] border-2 border-ink p-5">
                <p class="text-lg font-bold">Nobody with {{ $bg::spoken($group) }} can give in {{ \App\Support\Areas::reachLabel($place->city) }} today.</p>
                <p class="mt-1">{{ $others->isNotEmpty() ? 'Ask anyway: we’ll go to the matching groups below.' : 'Try another city nearby.' }}</p>
            </div>
        @endforelse

        @if ($resting->isNotEmpty())
            <p class="mt-6 text-mute">{{ $resting->count() }} more {{ $resting->count() === 1 ? 'is' : 'are' }} resting after a recent donation. The next is ready on {{ $resting->first()->readyOn()->format('j F') }}.</p>
        @endif

        @if ($others->isNotEmpty())
            <section class="mt-10">
                <h2 class="border-b-2 border-ink pb-1.5 text-lg font-extrabold">Other groups that can match</h2>
                <p class="mt-2 max-w-prose text-mute">Their red cells suit a {{ $bg::spoken($group) }} patient. The hospital decides whether to use them.</p>
                <ul class="grid sm:grid-cols-2 sm:gap-x-10">@foreach ($others as $d)<x-donor-row :donor="$d" :place="$place" :group="$group" />@endforeach</ul>
            </section>
        @elseif (! $otherGroups)
            <p class="mt-10 max-w-prose border-t border-line pt-5">Only O negative donors can give to an O negative patient, so start early and ask the blood bank to look as well.</p>
        @endif
    </div>
</div>
@endsection
