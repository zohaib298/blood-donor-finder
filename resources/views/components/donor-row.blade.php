@props(['donor', 'place', 'group'])
<li {{ $attributes->class(['flex items-center gap-3.5 border-b border-line py-3']) }}>
    <x-bag-label :group="$donor->blood_group" class="h-11 w-14 shrink-0 text-xl" />
    <div class="min-w-0 flex-1">
        <p class="font-bold">{{ $donor->name }}</p>
        <p class="font-semibold tabular-nums">{{ ($km = $donor->distanceKm($place->lat, $place->lng)) < 1 ? 'Same area' : number_format($km, 1).' km' }}, {{ $donor->area }}</p>
        <p class="text-sm text-mute">{{ $donor->last_donated_on ? 'Last gave '.$donor->last_donated_on->diffForHumans(['parts' => 1]) : 'First-time donor' }}<br>Answers {{ $donor->reply_rate }}% of requests</p>
    </div>
    <a href="{{ route('contact', ['key' => $donor->key, 'group' => $group, 'place' => $place->value()]) }}" class="btn shrink-0 px-3.5" aria-label="{{ $chats->has($donor->key) ? 'Open messages with' : 'Contact' }} {{ $donor->name }}">{{ $chats->has($donor->key) ? 'Messages' : 'Contact' }}</a>
</li>
