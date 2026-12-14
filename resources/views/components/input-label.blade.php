@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-[13px] font-medium text-ink-secondary mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
