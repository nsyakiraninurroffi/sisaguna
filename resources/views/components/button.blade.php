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
        'secondary' => 'border border-brand-700 bg-white text-brand-800 hover:bg-brand-50',
        'danger' => 'border border-red-700 bg-white text-red-700 hover:bg-red-50',
        default => 'border border-transparent bg-brand-700 text-white hover:bg-brand-800',
    };

    $sizeClasses = match ($size) {
        'lg' => 'px-5 py-3 text-base min-h-[48px]',
        default => 'px-4 py-2.5 text-sm min-h-[44px]',
    };

    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed';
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
