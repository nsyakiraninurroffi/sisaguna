@props([
    'variant' => 'primary',
    'type' => 'submit',
    'href' => null,
    'size' => 'md',
    'loadingText' => 'Memproses...',
    'confirm' => null,
])

@php
    $isGlassVariant = in_array($variant, ['glass', 'glass-primary'], true);

    $variantClasses = match ($variant) {
        'glass' => 'glass-btn glass-btn--glass',
        'glass-primary' => 'glass-btn glass-btn--primary',
        'secondary' => 'sg-btn-tactile rounded-[var(--radius-control)] border border-cream-300 bg-white text-brand-800 hover:bg-brand-50 hover:border-brand-200',
        'accent' => 'sg-btn-tactile rounded-[var(--radius-control)] border border-transparent bg-accent-600 text-white hover:bg-accent-700 shadow-xs',
        'danger' => 'sg-btn-tactile rounded-[var(--radius-control)] border border-red-300 bg-white text-red-700 hover:bg-red-50 hover:border-red-400',
        default => 'sg-btn-tactile rounded-[var(--radius-control)] border border-transparent bg-brand-700 text-white hover:bg-brand-800 shadow-xs',
    };

    $sizeClasses = match ($size) {
        'lg' => $isGlassVariant ? 'px-6 py-3 text-base min-h-[48px]' : 'px-5 py-3 text-base min-h-[48px]',
        'sm' => $isGlassVariant ? 'px-4 py-2 text-xs min-h-[44px]' : 'px-3.5 py-2 text-xs min-h-[44px]',
        default => $isGlassVariant ? 'px-5 py-2.5 text-sm min-h-[44px]' : 'px-4 py-2.5 text-sm min-h-[44px]',
    };

    $baseClasses = 'inline-flex items-center justify-center gap-2 font-semibold cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$baseClasses, $variantClasses, $sizeClasses]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($type === 'submit')
            data-submit-button
            data-loading-text="{{ $loadingText }}"
        @endif
        @if ($confirm)
            data-confirm="{{ $confirm }}"
        @endif
        {{ $attributes->class([$baseClasses, $variantClasses, $sizeClasses]) }}
    >
        {{ $slot }}
    </button>
@endif
