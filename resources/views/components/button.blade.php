@props([
    'variant' => 'primary',
    'type' => 'submit',
    'href' => null,
    'size' => 'md',
    'loadingText' => 'Memproses...',
    'confirm' => null,
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border-cream-300 bg-field text-brand-800 hover:bg-brand-50 hover:border-brand-200',
        'accent' => 'border-transparent bg-accent-solid text-white hover:bg-accent-solid-hover',
        'danger' => 'border-red-300 bg-field text-red-700 hover:bg-red-50 hover:border-red-400',
        default => 'border-transparent bg-solid text-on-solid hover:bg-solid-hover',
    };

    $sizeClasses = match ($size) {
        'lg' => 'px-5 py-3 text-base min-h-[48px]',
        'sm' => 'px-3.5 py-2 text-xs min-h-[44px]',
        default => 'px-4 py-2.5 text-sm min-h-[44px]',
    };

    $baseClasses = 'sg-btn-tactile inline-flex items-center justify-center gap-2 rounded-[var(--radius-control)] border font-semibold cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed';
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
