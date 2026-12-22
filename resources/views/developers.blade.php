@extends('layouts.app', ['title' => 'API'])
@section('content')
@php($base = url('/api/v1'))
<div class="max-w-3xl">
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">API</h1>
    <p class="mt-2 text-lg">Read-only JSON, no key, 90 requests a minute. Donors come back without names. All data is made up, except hospital names.</p>
    @foreach ([
        ['GET', '/donors', 'Donors who can give today, best match first.', 'group (B%2B), place (Lahore|Gulberg), limit (1 to 50)', '/donors?group=B%2B&place=Lahore%7CGulberg&limit=3'],
        ['GET', '/compatibility/{group}', 'Who a blood group can give to and receive from.', null, '/compatibility/O-'],
        ['GET', '/shortages', 'Donors available against bags needed, by region and group.', null, '/shortages'],
        ['GET', '/hospitals', 'Hospital names and their area, for autocomplete.', 'q (at least 2 letters)', '/hospitals?q=shifa'],
        ['POST', '/read-message', 'Pulls the group, bags, hospital, area and time out of a message.', 'message (up to 1,500 characters)', null],
    ] as [$verb, $path, $what, $params, $try])
        <section class="mt-6 border-t-2 border-ink pt-4">
            <h2 class="text-xl font-extrabold break-all"><span class="text-vein">{{ $verb }}</span> /api/v1{{ $path }}</h2>
            <p class="mt-1">{{ $what }}</p>
            @if ($params)<p class="mt-1 text-mute">Send: {{ $params }}</p>@endif
            @if ($try)<a href="{{ $base.$try }}" class="link mt-2 inline-block break-all">Try it</a>
            @else<pre class="mt-2 overflow-x-auto rounded-[3px] bg-wash p-3 text-sm">curl -X POST {{ $base }}/read-message -H "Accept: application/json" \
  -d "message=B+ blood needed, 2 bottles, PIMS hospital, tomorrow"</pre>@endif
        </section>
    @endforeach
</div>
@endsection
