@props([
    'as' => 'div',
    'padding' => 'p-5 sm:p-6',
    'hover' => false,
])

<{{ $as }} {{ $attributes->class([
    'rounded-[var(--radius-card)] border border-cream-200 bg-white shadow-[var(--shadow-card)]',
    'sg-transition hover:shadow-[var(--shadow-elevated)] hover:border-cream-300' => $hover,
    $padding,
]) }}>
    {{ $slot }}
</{{ $as }}>
