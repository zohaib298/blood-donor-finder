@props(['label', 'value' => null])
<div data-place-picker data-areas="{{ json_encode(config('areas')) }}">
    <label for="place" class="block font-bold">{{ $label }}</label>
    <div class="mt-1.5 flex flex-wrap gap-2">
        <select id="place" name="place" required class="min-w-0 flex-1 basis-56">
            <option value="">Choose the area</option>
            @foreach (config('areas') as $city => $areas)
                <optgroup label="{{ $city }}">
                    @foreach (array_keys($areas) as $area)<option value="{{ $city }}|{{ $area }}" @selected(old('place', $value) === "{$city}|{$area}")>{{ $area }}, {{ $city }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
        <button type="button" data-locate class="btn" hidden>Use my location</button>
    </div>
    <p data-locate-status role="status" class="mt-1 text-sm text-mute empty:hidden"></p>
    @error('place')<p class="mt-1 font-semibold text-vein">{{ $message }}</p>@enderror
</div>
