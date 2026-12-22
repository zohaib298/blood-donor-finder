@extends('layouts.app', ['title' => 'Give blood'])
@section('content')
<form method="POST" action="{{ route('give.store') }}" class="mx-auto max-w-2xl">
    @csrf
    <div class="flex flex-wrap items-end justify-between gap-x-8">
        <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Make a donor card</h1>
        <p lang="ur" class="urdu text-2xl">خون دیں، زندگی بچائیں</p>
    </div>
    <p class="mt-2 text-lg">In this demo your card stays in your own browser for one day. Nobody else sees it.</p>
    <fieldset class="mt-7"><legend class="mb-2 font-bold">Your blood group</legend><x-group-picker /></fieldset>
    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <div>
            <label for="name" class="block font-bold">First name</label>
            <input id="name" name="name" value="{{ old('name') }}" maxlength="40" required autocomplete="given-name" class="mt-1.5 w-full">
            @error('name')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="last" class="block font-bold">Last time you gave blood</label>
            <input id="last" type="date" name="last_donated_on" value="{{ old('last_donated_on') }}" max="{{ today()->toDateString() }}" class="mt-1.5 w-full">
            <p class="mt-1 text-sm text-mute">Leave empty if you never have.</p>
            @error('last_donated_on')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="mt-6"><x-place-picker label="Your area" /></div>
    <label class="mt-6 flex items-start gap-3"><input type="checkbox" name="fit" value="1" class="mt-1 h-5 w-5 shrink-0" @checked(old('fit'))><span>I am 18 to 65, weigh at least 50 kg and feel well. <span class="text-mute">The blood bank will check again before you give.</span></span></label>
    @error('fit')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
    <button class="btn btn-main mt-6 px-8 text-lg">Make my card</button>
</form>
@endsection
