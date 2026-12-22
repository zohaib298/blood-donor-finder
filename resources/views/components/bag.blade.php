@props(['full' => false, 'group'])
{{-- One bag of blood: an outline until a donor is confirmed for it. --}}
<svg viewBox="0 0 60 84" {{ $attributes }} role="img" aria-label="{{ $full ? 'Bag with a donor' : 'Bag still needed' }}">
    <path d="M22 6V1M38 6V1" stroke="#1c1719" stroke-width="3"/>
    <path d="M10 6h40a7 7 0 0 1 7 7v44c0 10-8 15-17 15H20C11 72 3 67 3 57V13a7 7 0 0 1 7-7z" fill="{{ $full ? '#8e1029' : '#fff' }}" stroke="#1c1719" stroke-width="3" @unless($full) stroke-dasharray="5 4" @endunless/>
    <path d="M30 72v11" stroke="#1c1719" stroke-width="3"/>
    @if ($full)<rect x="13" y="22" width="34" height="26" rx="2" fill="#fff"/><path d="m21 35 6 6 12-13" fill="none" stroke="#1c1719" stroke-width="4"/>@endif
</svg>
