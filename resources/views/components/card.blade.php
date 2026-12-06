@props([
    'as' => 'div',
    'variant' => null,
    'padding' => 'p-5 sm:p-6',
    'interactive' => null,
    'hover' => false,
    'glass' => false,
])

@php
    $resolvedVariant = $variant ?? ($glass ? 'glass' : 'default');
    $isGlass = in_array($resolvedVariant, ['glass', 'glass-strong'], true);
    $isInteractive = (bool) ($interactive ?? $hover);
@endphp

<{{ $as }} {{ $attributes->class([
    'glass glass-card' => $resolvedVariant === 'glass',
    'glass-strong glass-card' => $resolvedVariant === 'glass-strong',
    'glass-interactive' => $isGlass && $isInteractive,
    'rounded-[var(--radius-card)] border border-cream-200 bg-white/92 shadow-[var(--shadow-card)]' => ! $isGlass,
    'sg-transition hover:shadow-[var(--shadow-elevated)] hover:border-cream-300' => ! $isGlass && $isInteractive,
    $padding,
]) }}>
    {{ $slot }}
</{{ $as }}>
