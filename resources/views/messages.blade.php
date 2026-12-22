@extends('layouts.app', ['title' => 'Messages'])
@section('content')
<div class="max-w-2xl">
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">Messages</h1>
    @if ($donors->isEmpty())
        <p class="mt-3 text-lg">You have not written to a donor yet. <a href="{{ route('home') }}" class="link">Find donors</a></p>
    @else
        <ul class="mt-6 border-t-2 border-ink">
            @foreach ($donors as $d)
                @php($last = Arr::last($chats->messages($d)))
                <li class="flex items-center gap-4 border-b border-line py-4">
                    <x-bag-label :group="$d->blood_group" class="h-12 w-16 shrink-0 text-[1.35rem]" />
                    <div class="min-w-0 flex-1">
                        <p><strong>{{ $d->name }}</strong>, {{ $d->area }}</p>
                        <p class="truncate text-mute">{{ $last['mine'] ? 'You: ' : '' }}{{ $last['text'] }}</p>
                    </div>
                    <a href="{{ route('contact', $d->key) }}" class="btn shrink-0" aria-label="Open messages with {{ $d->name }}">Open</a>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-mute">Kept in your own browser for one day.</p>
    @endif
</div>
@endsection
