@extends('layouts.app', ['title' => 'Dashboard'])
@section('content')
@php($bg = \App\Support\BloodGroup::class)
<h1 class="text-3xl font-black tracking-tight sm:text-4xl">Where blood will run short</h1>
<p class="mt-2 max-w-prose text-lg">
    @if ($short->isEmpty()) Every group has enough donors for today’s requests.
    @else There {{ $short->count() === 1 ? 'is' : 'are' }} {{ $short->count() }} {{ Str::plural('shortage', $short->count()) }} today. The most urgent is {{ $bg::spoken(($worst = $short->sortBy(fn ($c) => $c['ready'] / max(1, $c['bags']))->first())['group']) }} in {{ $worst['region'] }}: {{ $worst['ready'] }} {{ Str::plural('donor', $worst['ready']) }} for {{ $worst['bags'] }} {{ Str::plural('bag', $worst['bags']) }}.@endif
</p>
<p class="mt-1 max-w-prose text-mute">Demo figures, worked out from made-up donors and requests.</p>

<div class="relative mt-7 overflow-x-auto">
    <table class="w-full min-w-[46rem] table-fixed border-separate border-spacing-1.5 text-center">
        <caption class="sr-only">Donors who can give today for each blood group and region, with bags needed</caption>
        <thead><tr><th scope="col" class="w-32 text-left text-sm font-semibold">Patients in</th>@foreach ($bg::ALL as $g)<th scope="col"><x-bag-label :group="$g" class="h-11 w-full text-xl" /></th>@endforeach</tr></thead>
        <tbody>
            @foreach ($shortages as $row)
                <tr>
                    <th scope="row" class="pr-2 text-left leading-tight font-bold">{{ $row['region'] }}</th>
                    @foreach ($row['cells'] as $c)
                        <td @class(['h-[5.25rem] rounded-[4px] border-2 px-1 align-middle leading-tight', 'border-vein bg-vein text-white' => $c['status'] === 'short', 'border-ink bg-group-a' => $c['status'] === 'tight', 'border-line bg-white' => $c['status'] === 'enough'])>
                            <span class="block text-2xl font-black tabular-nums">{{ $c['ready'] }}</span>
                            <span class="block text-sm">{{ $c['bags'] ? 'for '.$c['bags'].' '.Str::plural('bag', $c['bags']) : 'no request' }}</span>
                            <span class="block text-sm font-bold">{{ ucfirst($c['status']) }}</span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="mt-3 max-w-prose text-sm text-mute">The large number is how many donors with a compatible group can give today. We want {{ \App\Support\Shortages::PER_BAG }} for each bag, because not everyone can come. Below that is short, and below double that is tight.</p>

<div class="mt-14 grid gap-x-14 gap-y-12 lg:grid-cols-2">
    <section>
        <h2 class="text-2xl font-black tracking-tight">Donors coming back each week</h2>
        <p class="mt-1 text-mute">{{ number_format($ready) }} can give today. {{ number_format($resting) }} are resting and return over the next 12 weeks.</p>
        @php($max = max(1, ...array_column($returning, 'n')))
        <figure class="relative mt-5" data-columns>
            <svg viewBox="0 0 600 240" class="w-full" role="img" aria-label="Column chart of donors finishing their rest in each of the next 12 weeks. The same numbers are in the table below.">
                <line x1="0" x2="600" y1="205" y2="205" stroke="#1c1719" stroke-width="2"/>
                @foreach ($returning as $i => $w)
                    @php($h = round($w['n'] / $max * 165))
                    @php($x = $i * 50 + 12)
                    <rect class="column-hit" x="{{ $i * 50 }}" y="0" width="50" height="205" fill="transparent" tabindex="0" data-tip="Week of {{ $w['from']->format('j M') }}: {{ $w['n'] }} {{ Str::plural('donor', $w['n']) }}"/>
                    @if ($h)<path class="column" pointer-events="none" d="M{{ $x }} 205v-{{ max(0, $h - 4) }}q0-4 4-4h18q4 0 4 4v{{ max(0, $h - 4) }}z"/>@endif
                    @if ($w['n'] === $max && ! isset($labelled))@php($labelled = true)<text x="{{ $x + 13 }}" y="{{ 197 - $h }}" text-anchor="middle" font-size="17" font-weight="800" fill="#1c1719">{{ $w['n'] }}</text>@endif
                    @if ($i % 3 === 0)<text x="{{ $x + 13 }}" y="230" text-anchor="middle" font-size="15" fill="#635a5d">{{ $w['from']->format('j M') }}</text>@endif
                @endforeach
            </svg>
            <output data-tip-box class="pointer-events-none absolute top-0 left-0 rounded-[3px] bg-ink px-2.5 py-1.5 text-sm whitespace-nowrap text-white" hidden></output>
        </figure>
        <details class="mt-2"><summary class="link inline">Show as a table</summary>
            <table class="mt-3 w-full max-w-sm"><thead><tr class="border-b-2 border-ink text-left"><th scope="col">Week of</th><th scope="col" class="text-right">Donors</th></tr></thead><tbody>@foreach ($returning as $w)<tr class="border-b border-line"><td class="py-1">{{ $w['from']->format('j F') }}</td><td class="text-right tabular-nums">{{ $w['n'] }}</td></tr>@endforeach</tbody></table>
        </details>
    </section>
    <section>
        <h2 class="text-2xl font-black tracking-tight">Open requests</h2>
        <p class="mt-1 text-mute">{{ $requests->count() }} open, {{ $requests->sum('units') }} bags in all. Most urgent first.</p>
        <ul class="mt-4 border-t-2 border-ink">
            @foreach ($requests->take(7) as $r)
                <li class="flex items-center gap-4 border-b border-line py-2.5">
                    <x-bag-label :group="$r->blood_group" class="h-10 w-14 shrink-0 text-lg" />
                    <p class="min-w-0 flex-1"><strong>{{ $r->hospital }}</strong><span class="block text-sm text-mute">{{ $r->city }}</span></p>
                    <p class="shrink-0 text-right text-sm"><span @class(['block font-bold', 'text-vein' => $r->needed === 'now'])>{{ $r->whenLabel() }}</span>{{ $r->units }} {{ Str::plural('bag', $r->units) }}</p>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
