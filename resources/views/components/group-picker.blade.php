@props(['value' => null, 'big' => false])
<div {{ $attributes->class(['grid grid-cols-4 gap-2.5 sm:gap-4']) }}>
    @foreach (\App\Support\BloodGroup::ALL as $g)
        <label class="pick relative block">
            <input type="radio" name="group" value="{{ $g }}" required @checked(old('group', $value) === $g)>
            <x-bag-label :group="$g" :words="$big" :class="$big ? 'h-28 w-full text-[1.6rem] sm:h-40 sm:text-6xl' : 'h-16 w-full text-2xl sm:text-3xl'" />
        </label>
    @endforeach
</div>
@error('group')<p class="mt-2 font-semibold text-vein">{{ $message }}</p>@enderror
