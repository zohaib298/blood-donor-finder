@props(['donor', 'place'])
<li {{ $attributes->class(['flex items-center gap-3.5 border-b border-line py-3']) }}>
    <x-bag-label :group="$donor->blood_group" class="h-11 w-14 shrink-0 text-xl" />
    <div class="min-w-0 flex-1">
        <p class="font-bold">{{ $donor->name }}</p>
        <p class="text-sm text-mute">{{ $donor->last_donated_on ? 'Last gave '.$donor->last_donated_on->diffForHumans(['parts' => 1]) : 'First-time donor' }}. Answers {{ $donor->reply_rate }}% of requests</p>
    </div>
    <p class="shrink-0 text-right text-sm"><span class="block text-base font-bold tabular-nums">{{ ($km = $donor->distanceKm($place->lat, $place->lng)) < 1 ? 'Same area' : number_format($km, 1).' km' }}</span>{{ $donor->area }}</p>
</li>
