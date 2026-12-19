@props([
    'compact' => false,
    'iconOnly' => false,
])

@php
    $sizeClasses = match (true) {
        $iconOnly => 'h-11 w-11 lg:h-[38px] lg:w-[38px] shrink-0',
        $compact => 'h-11 lg:h-9 px-3 lg:px-2.5 text-xs font-medium',
        default => 'h-11 lg:h-9 px-3.5 lg:px-3 text-[13px] font-medium',
    };
    $iconSize = $iconOnly ? 17 : 15;
@endphp

<button
    type="button"
    x-data="{
        isDark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.isDark = !this.isDark;
            document.documentElement.classList.toggle('dark', this.isDark);
            try {
                localStorage.setItem('qlvb-theme', this.isDark ? 'dark' : 'light');
            } catch (e) {}
        }
    }"
    x-on:click="toggle()"
    :aria-label="isDark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối'"
    :title="isDark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối'"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center justify-center gap-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-ink-secondary hover:text-ink ' . $sizeClasses,
    ]) }}
>
    <template x-if="!isDark">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="moon" :size="$iconSize" />
            @if (! $iconOnly)
                <span>Tối</span>
            @endif
        </span>
    </template>
    <template x-if="isDark">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="sun" :size="$iconSize" />
            @if (! $iconOnly)
                <span>Sáng</span>
            @endif
        </span>
    </template>
</button>
