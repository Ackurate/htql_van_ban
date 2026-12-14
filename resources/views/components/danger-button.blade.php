<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-lg bg-danger hover:opacity-90 text-white text-sm font-medium border border-transparent transition-[opacity,transform] duration-150 ease-archival active:scale-[0.98] focus-visible:outline-none disabled:opacity-50 disabled:cursor-not-allowed',
]) }}>
    {{ $slot }}
</button>
