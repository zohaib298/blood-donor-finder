@php($done = $request->unitsLeft() === 0)
@php($replies = $dispatch->replies())
<div data-active="{{ $dispatch->isActive() ? 1 : 0 }}" data-version="{{ $replies->count() }}-{{ $dispatch->asked->count() }}-{{ $dispatch->radius }}" data-points="{{ json_encode($dispatch->mapPoints()) }}" data-radius="{{ $dispatch->radius }}">
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ $done ? 'You have enough donors' : ($request->confirmedCount() ? $request->unitsLeft().' '.Str::plural('bag', $request->unitsLeft()).' still needed' : 'Asking donors near you') }}</h1>
    <div class="mt-5 flex flex-wrap gap-3">
        @foreach (range(1, $request->units) as $n)<x-bag :group="$request->blood_group" :full="$n <= $request->confirmedCount()" class="h-24 w-auto sm:h-28" />@endforeach
    </div>
    <p class="mt-4 text-lg">
        @if ($done) We told the others they are not needed today.
        @elseif ($dispatch->asked->isEmpty() && ! $dispatch->isActive()) No matching donor in {{ \App\Support\Areas::reachLabel($request->city) }} can give today. Ask the hospital’s blood bank.
        @elseif ($dispatch->isActive()) {{ $dispatch->asked->count() }} {{ Str::plural('donor', $dispatch->asked->count()) }} asked within {{ $dispatch->radius }} km, {{ $replies->count() }} answered. New answers appear here.
        @else Everyone we asked has answered. @endif
    </p>

    <ul class="mt-6 border-t-2 border-ink">
        @foreach ($replies as $r)
            @php($d = $r['donor'])
            @php($in = isset($request->confirmed[$d->key]))
            <li data-key="{{ $d->key }}" @class(['flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-line py-4', 'text-mute' => ! $r['yes']])>
                <x-bag-label :group="$d->blood_group" :class="'h-12 w-16 shrink-0 text-[1.35rem] '.($r['yes'] ? '' : 'opacity-50')" />
                <div class="min-w-0 flex-1 basis-52">
                    <p><strong>{{ $d->name }}</strong>, {{ $d->area }}, {{ $r['km'] < 1 ? 'same area' : number_format($r['km'], 1).' km' }}</p>
                    <p>“{{ $r['text'] }}”</p>
                    @if ($in)<p class="mt-1 font-bold">Confirmed. You have their number now.</p>
                    @elseif ($r['yes'])<p class="text-sm text-mute">Match {{ $r['score'] }} of 100. Answers {{ $d->reply_rate }}% of requests.</p>@endif
                </div>
                @if ($in)<a href="{{ route('contact', $d->key) }}" class="btn">Contact {{ Str::before($d->name, ' ') }}</a>@endif
                @if ($r['yes'] && ! $in && ! $done)
                    <form method="POST" action="{{ route('ask.confirm', $request) }}">@csrf<input type="hidden" name="donor" value="{{ $d->key }}"><button class="btn btn-main">Confirm {{ Str::before($d->name, ' ') }}</button></form>
                @endif
            </li>
        @endforeach
        @if ($replies->isEmpty() && $dispatch->isActive())<li class="py-5 text-mute">Waiting for the first answer. It takes a few seconds in the demo.</li>@endif
    </ul>

    <details class="mt-7" data-log>
        <summary class="link inline">See every step</summary>
        <ol class="mt-3 space-y-1.5">@foreach ($dispatch->log as $l)<li class="flex gap-4"><span class="w-12 shrink-0 text-right text-mute tabular-nums">{{ intdiv($l['at'], 60) }}:{{ str_pad($l['at'] % 60, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $l['text'] }}</span></li>@endforeach</ol>
    </details>
</div>
