@props([
    'compact' => false,
])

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
        'class' => 'inline-flex items-center justify-center gap-2 rounded-lg border border-hairline bg-surface hover:bg-hover text-ink-secondary hover:text-ink transition-colors duration-150 ease-archival '
            . ($compact ? 'h-9 px-2.5 text-xs font-medium' : 'h-9 px-3 text-[13px] font-medium'),
    ]) }}
>
    <template x-if="!isDark">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="moon" size="15" class="text-ink-muted" />
            <span>Tối</span>
        </span>
    </template>
    <template x-if="isDark">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="sun" size="15" class="text-ink-muted" />
            <span>Sáng</span>
        </span>
    </template>
</button>
