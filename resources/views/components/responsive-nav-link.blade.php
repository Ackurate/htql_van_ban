@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-2 border-accent text-start text-sm font-medium text-ink bg-raised focus:outline-none transition-colors duration-150 ease-archival'
            : 'block w-full ps-3 pe-4 py-2 border-l-2 border-transparent text-start text-sm font-medium text-ink-secondary hover:text-ink hover:bg-hover hover:border-line-strong focus:outline-none transition-colors duration-150 ease-archival';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
