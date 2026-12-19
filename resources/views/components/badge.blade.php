@props([
    'tone' => 'neutral',
    'dot' => false,
    'mono' => false,
])

@php
    $toneClasses = match ($tone) {
        'accent' => 'bg-accent-soft text-accent-text border-hairline',
        'info' => 'bg-info-soft text-info border-hairline',
        'positive' => 'bg-positive-soft text-positive border-hairline',
        'warning' => 'bg-warning-soft text-warning border-hairline',
        'danger' => 'bg-danger-soft text-danger border-hairline',
        default => 'bg-raised text-ink-secondary border-hairline',
    };

    $dotClasses = match ($tone) {
        'accent' => 'bg-accent-text',
        'info' => 'bg-info',
        'positive' => 'bg-positive',
        'warning' => 'bg-warning',
        'danger' => 'bg-danger',
        default => 'bg-ink-muted',
    };
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium leading-4 whitespace-nowrap '
        . $toneClasses
        . ($mono ? ' font-mono tabular' : ''),
]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
