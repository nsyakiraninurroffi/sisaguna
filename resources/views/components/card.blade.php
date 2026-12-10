@props([
    'as' => 'div',
    'padding' => 'p-5 sm:p-6',
    'hover' => false,
    'glass' => false,
])

<{{ $as }} {{ $attributes->class([
    'rounded-[var(--radius-card)]',
    'glass' => $glass,
    'glass-card' => ! $glass,
    'sg-transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-elevated)]' => $hover,
    $padding,
]) }}>
    {{ $slot }}
</{{ $as }}>
