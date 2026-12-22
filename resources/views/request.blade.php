@extends('layouts.app', ['title' => 'My request'])
@section('content')
@php($bg = \App\Support\BloodGroup::class)
<div class="grid items-start gap-x-12 gap-y-8 lg:grid-cols-[19rem_minmax(0,1fr)] lg:grid-rows-[auto_1fr]">
    <aside class="flex flex-wrap gap-x-5 lg:block">
        <x-bag-label :group="$request->blood_group" words class="h-32 w-36 shrink-0 text-5xl lg:h-56 lg:w-full lg:text-8xl" />
        <div class="min-w-0 flex-1">
        <p class="text-lg font-bold lg:mt-4">{{ $request->hospital }}</p>
        <p>{{ $request->area }}, {{ $request->city }}</p>
        <p class="mt-1">{{ $request->units }} {{ Str::plural('bag', $request->units) }}, {{ lcfirst($request->whenLabel()) }}</p>
        </div>
        @php($text = "[DEMO] {$bg::spoken($request->blood_group)} blood needed: {$request->units} ".Str::plural('bag', $request->units).', '.lcfirst($request->whenLabel()).". {$request->hospital}, {$request->area}, {$request->city}. This is a test message from a demo app, please do not act on it.")
        <a href="https://wa.me/?text={{ rawurlencode($text) }}" target="_blank" rel="noopener" class="btn mt-4 w-full">Share on WhatsApp</a>
        <form method="POST" action="{{ route('ask.close', $request) }}" class="mt-3">@csrf @method('DELETE')<button class="link">Close this request</button></form>
    </aside>
    <div id="replies" class="lg:row-span-2" data-url="{{ route('ask.replies', $request) }}" aria-live="polite">@include('partials.replies')</div>
    <div>
        <div class="h-72 w-full rounded-[4px] overflow-hidden border-2 border-ink bg-wash" id="live-map" data-map data-here="{{ json_encode([$request->lat, $request->lng, $request->area]) }}" data-points="{{ json_encode($dispatch->mapPoints()) }}" data-radius="{{ $dispatch->radius }}" role="img" aria-label="Map of the areas where donors were asked"></div>
        <p class="mt-2 text-sm text-mute">Red: said yes. Yellow: no answer yet. Dashed: cannot come. The ring is how far we have searched.</p>
    </div>
</div>
@endsection
