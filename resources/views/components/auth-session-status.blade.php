@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg bg-positive-soft border border-hairline px-3.5 py-2.5 text-sm font-medium text-positive']) }}>
        {{ $status }}
    </div>
@endif
