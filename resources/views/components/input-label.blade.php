@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-label-md text-[13px] font-medium text-on-surface']) }}>
    {{ $value ?? $slot }}
</label>
