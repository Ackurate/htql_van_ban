@props([
    'type' => 'success',
    'dismissible' => true,
])

@php
    $wrapperClasses = match ($type) {
        'error' => 'bg-danger-soft text-danger border-hairline',
        'warning' => 'bg-warning-soft text-warning border-hairline',
        'info' => 'bg-accent-soft text-accent-text border-hairline',
        default => 'bg-positive-soft text-positive border-hairline',
    };

    $iconName = match ($type) {
        'error' => 'shield-alert',
        'warning' => 'alert-triangle',
        'info' => 'info',
        default => 'check-circle',
    };
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition:leave="transition ease-archival duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    role="alert"
    {{ $attributes->merge(['class' => 'flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm ' . $wrapperClasses]) }}
>
    <div class="flex items-start gap-2.5">
        <x-icon :name="$iconName" size="18" class="mt-0.5" />
        <div class="text-ink leading-5">{{ $slot }}</div>
    </div>

    @if ($dismissible)
        <button
            type="button"
            x-on:click="show = false"
            aria-label="Đóng thông báo"
            class="inline-flex h-6 w-6 items-center justify-center rounded-md text-ink-muted hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival"
        >
            <x-icon name="x" size="16" />
        </button>
    @endif
</div>
