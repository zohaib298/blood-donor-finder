@extends('layouts.app')
@section('content')
@php($bg = \App\Support\BloodGroup::class)
<form method="GET" action="{{ route('donors') }}">
    <fieldset>
        <legend class="flex w-full flex-wrap items-end justify-between gap-x-8">
            <span class="text-4xl leading-tight font-black tracking-tight sm:text-5xl" role="heading" aria-level="1">Which blood group is needed?</span>
            <span lang="ur" class="urdu text-2xl sm:text-3xl">کون سا بلڈ گروپ چاہیے؟</span>
        </legend>
        <x-group-picker big class="mt-6 sm:mt-7" />
    </fieldset>
    <div class="mt-7 grid items-start gap-4 md:grid-cols-[1fr_auto]">
        <x-place-picker label="Where is the patient?" />
        <button class="btn btn-main px-8 text-lg md:mt-[1.9rem]">Find donors</button>
    </div>
</form>

<section class="mt-16 grid gap-x-14 gap-y-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,34rem)]">
    <div>
        <h2 class="text-3xl font-black tracking-tight">Who can give to whom</h2>
        <p class="mt-3 max-w-prose text-lg">Read across from the patient. A filled square means that donor’s red cells are safe for them. O negative can go to anyone, and AB positive can receive from anyone.</p>
        <p class="mt-3 max-w-prose text-mute">This is for red cells. When whole blood is given, hospitals look for the same group, so we always list same-group donors first.</p>
        <div class="mt-8 border-t-2 border-ink pt-6">
            <h2 class="text-2xl font-black tracking-tight">Can you give?</h2>
            <p class="mt-2 max-w-prose">Make a donor card in a minute. You’ll only be asked when your group is needed nearby and you have rested for 12 weeks.</p>
            <a href="{{ route('give') }}" class="btn mt-4">Make a donor card</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-separate border-spacing-1 text-center">
            <caption class="sr-only">Red cell compatibility between donor and patient blood groups</caption>
            <thead><tr><th scope="col" class="pr-1 text-left text-sm leading-tight font-semibold">Patient</th>
                @foreach ($bg::ALL as $d)<th scope="col" class="pb-1 text-sm font-bold" aria-label="Donor {{ $bg::spoken($d) }}">{{ str_replace('-', '−', $d) }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($bg::ALL as $p)
                    <tr><th scope="row" class="w-14 pr-1"><x-bag-label :group="$p" class="h-10 w-14 text-lg" /></th>
                        @foreach ($bg::ALL as $d)
                            @php($ok = $bg::canGive($d, $p))
                            <td @class(['h-10 min-w-7 rounded-[3px]', 'bg-vein' => $ok, 'bg-wash' => ! $ok])><span class="sr-only">{{ $ok ? 'Yes' : 'No' }}</span></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
