@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge([
    'class' => 'min-h-[42px] rounded-lg border border-line-strong bg-surface text-ink text-sm px-3 py-2 placeholder:text-ink-muted focus:border-accent focus:ring-1 focus:ring-accent transition-[border-color,background-color] duration-150 ease-archival disabled:bg-raised disabled:text-ink-muted',
]) }}>
