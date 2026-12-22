@php($done = $request->unitsLeft() === 0)
@php($waiting = $asked->count() - $replies->count())
<div data-waiting="{{ $done ? 0 : $waiting }}">
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ $done ? 'You have enough donors' : ($request->confirmedCount() ? $request->unitsLeft().' '.Str::plural('bag', $request->unitsLeft()).' still needed' : 'Asking donors near you') }}</h1>
    <div class="mt-5 flex flex-wrap gap-3">
        @foreach (range(1, $request->units) as $n)<x-bag :group="$request->blood_group" :full="$n <= $request->confirmedCount()" class="h-24 w-auto sm:h-28" />@endforeach
    </div>
    <p class="mt-4 text-lg">
        @if ($done) We told the others they are not needed today.
        @elseif ($asked->isEmpty()) No matching donor in {{ \App\Support\Areas::reachLabel($request->city) }} can give today. Ask the hospital’s blood bank.
        @elseif ($waiting) {{ $asked->count() }} donors asked, {{ $replies->count() }} answered. New answers appear here.
        @else Everyone we asked has answered. @endif
    </p>

    <ul class="mt-6 border-t-2 border-ink">
        @foreach ($replies->reverse() as $r)
            @php($d = $r['donor'])
            @php($in = in_array($d->key, $request->confirmed ?? [], true))
            <li data-key="{{ $d->key }}" @class(['flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-line py-4', 'text-mute' => ! $r['yes']])>
                <x-bag-label :group="$d->blood_group" :class="'h-12 w-16 shrink-0 text-2xl '.($r['yes'] ? '' : 'opacity-50')" />
                <div class="min-w-0 flex-1 basis-52">
                    <p><strong>{{ $d->name }}</strong>, {{ $d->area }}, {{ ($km = $d->distanceKm($request->lat, $request->lng)) < 1 ? 'same area' : number_format($km, 1).' km' }}</p>
                    <p>“{{ $r['text'] }}”</p>
                    @if ($in)<p class="mt-1 font-bold">Confirmed. Their phone number would appear here.</p>@endif
                </div>
                @if ($r['yes'] && ! $in && ! $done)
                    <form method="POST" action="{{ route('ask.confirm', $request) }}">@csrf<input type="hidden" name="donor" value="{{ $d->key }}"><button class="btn btn-main">Confirm {{ Str::before($d->name, ' ') }}</button></form>
                @endif
            </li>
        @endforeach
        @if ($replies->isEmpty() && $asked->isNotEmpty())<li class="py-5 text-mute">Waiting for the first answer. It takes a few seconds in the demo.</li>@endif
    </ul>
</div>
