@props(['group', 'words' => false])
@php($bg = \App\Support\BloodGroup::class)
<span {{ $attributes->class(['bag-label', 'g-'.$bg::abo($group), 'neg' => $bg::isNegative($group)]) }}>
    <span class="g" aria-hidden="true">{{ str_replace('-', '−', $group) }}</span><span class="sr-only">{{ $bg::spoken($group) }}</span>
    @if ($words)<span class="mt-[0.35em] text-[max(0.22em,13px)] leading-none font-semibold" aria-hidden="true">{{ $bg::isNegative($group) ? 'Negative' : 'Positive' }}</span>@endif
</span>
