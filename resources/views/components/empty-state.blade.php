@props([
    'icon' => 'file-text',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-12']) }}>
    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-raised border border-hairline text-ink-muted mb-3">
        <x-icon :name="$icon" size="20" />
    </div>
    <p class="text-sm font-medium text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-[13px] text-ink-secondary">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
