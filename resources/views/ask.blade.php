@extends('layouts.app', ['title' => 'Ask donors'])
@section('content')
<div class="mx-auto max-w-2xl">
<h1 class="text-3xl font-black tracking-tight sm:text-4xl">Ask donors</h1>
<p class="mt-2 text-lg">We ask the closest matches first and widen the search by ourselves if too few say yes. In this demo the answers are simulated and nobody is contacted.</p>

@if (session('found') !== null)
    <div role="status" class="mt-6 rounded-[4px] border-2 border-ink p-4 {{ session('found') ? 'bg-group-a' : '' }}">
        @if (session('found'))<p class="font-bold">Filled in from your message: {{ Arr::join(session('found'), ', ', ' and ') }}.</p>@else<p class="font-bold">We couldn’t find a blood request in that message.</p>@endif
        @if (session('missing'))<p>{{ session('found') ? 'Still needed: '.Arr::join(session('missing'), ', ', ' and ').'. Please check the rest too.' : 'Fill in the form below instead.' }}</p>@else<p>Check it before you ask.</p>@endif
    </div>
@else
    <form method="POST" action="{{ route('ask.read') }}" id="paste" class="mt-6 rounded-[4px] border-2 border-ink bg-wash p-5">
        @csrf
        <label for="message" class="block font-bold">Paste a WhatsApp message</label>
        <textarea id="message" name="message" rows="3" maxlength="1500" required class="mt-1.5 w-full rounded-[3px] border-2 border-ink bg-white p-3" placeholder="Urgent! B+ blood needed, 2 bottles, Shifa International Hospital Islamabad">{{ old('message') }}</textarea>
        @error('message')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2"><button class="btn">Fill in the form</button><button type="button" data-example class="link" hidden>Try an example</button></div>
    </form>
@endif

<form method="POST" action="{{ route('ask.store') }}">
    @csrf

    <fieldset class="mt-7"><legend class="mb-2 font-bold">Patient’s blood group</legend><x-group-picker :value="$group" /></fieldset>
    <div class="mt-6">
        <label for="hospital" class="block font-bold">Hospital</label>
        <input id="hospital" name="hospital" value="{{ old('hospital') }}" maxlength="100" required autocomplete="off" list="hospitals" data-suggest="{{ route('api.hospitals') }}" placeholder="Start typing, for example Mayo or Civil" class="mt-1.5 w-full">
        <datalist id="hospitals"></datalist>
        @error('hospital')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
    </div>
    <div class="mt-6"><x-place-picker label="Hospital’s area" :value="$place?->value()" /></div>
    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <div>
            <label for="units" class="block font-bold">Bags needed</label>
            <select id="units" name="units" class="mt-1.5 w-full">@foreach (range(1, 6) as $n)<option value="{{ $n }}" @selected((int) old('units', 2) === $n)>{{ $n }} {{ Str::plural('bag', $n) }}</option>@endforeach</select>
            @error('units')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="needed" class="block font-bold">When</label>
            <select id="needed" name="needed" class="mt-1.5 w-full">@foreach (\App\Models\BloodRequest::WHEN as $k => [$label])<option value="{{ $k }}" @selected(old('needed', 'today') === $k)>{{ $label }}</option>@endforeach</select>
        </div>
    </div>
    <p class="mt-6 text-mute">Please don’t enter a real patient’s details. The demo keeps what you type in your own browser for one day.</p>
    <button class="btn btn-main mt-5 px-8 text-lg">Ask donors</button>
</form>
</div>
@endsection
