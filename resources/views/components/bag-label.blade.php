@props(['group', 'words' => false])
@php($bg = \App\Support\BloodGroup::class)
<span {{ $attributes->class(['bag-label', 'g-'.$bg::abo($group), 'neg' => $bg::isNegative($group)]) }}>
    <span class="g" aria-hidden="true">{{ str_replace('-', '−', $group) }}</span><span class="sr-only">{{ $bg::spoken($group) }}</span>
    @if ($words)<span lang="ur" class="urdu mt-[0.12em] text-[max(0.24em,14px)] leading-[1.9]">{{ $bg::urdu($group) }}</span>@endif
</span>
