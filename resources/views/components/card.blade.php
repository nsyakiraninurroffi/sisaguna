@props([
    'as' => 'div',
    'padding' => 'p-5 sm:p-6',
    'hover' => false,
    'glass' => false,
])

<{{ $as }} {{ $attributes->class([
    'rounded-[var(--radius-card)]',
    'glass' => $glass,
    'border border-cream-200 bg-white shadow-[var(--shadow-card)]' => ! $glass,
    'sg-transition hover:border-cream-300' => $hover,
    $padding,
]) }}>
    {{ $slot }}
</{{ $as }}>
