@extends('layouts.app', ['title' => 'Ask donors'])
@section('content')
<form method="POST" action="{{ route('ask.store') }}" class="mx-auto max-w-2xl">
    @csrf
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Ask the nearest donors</h1>
    <p class="mt-2 text-lg">We ask up to three donors for each bag, nearest first. In this demo the answers are simulated and nobody is contacted.</p>

    <fieldset class="mt-7"><legend class="mb-2 font-bold">Patient’s blood group</legend><x-group-picker :value="$group" /></fieldset>
    <div class="mt-6"><x-place-picker label="Hospital’s area" :value="$place?->value()" /></div>
    <div class="mt-6">
        <label for="hospital" class="block font-bold">Hospital and ward</label>
        <input id="hospital" name="hospital" value="{{ old('hospital') }}" maxlength="100" required placeholder="Sample Hospital, Ward 3" class="mt-1.5 w-full">
        @error('hospital')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
    </div>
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
@endsection
