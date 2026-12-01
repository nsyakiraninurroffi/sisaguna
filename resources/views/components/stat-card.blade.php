@props([
    'label',
    'value',
    'subtitle' => null,
    'tone' => 'neutral',
])

@php
    $toneClasses = match ($tone) {
        'green' => 'border-green-200 bg-white',
        'green-soft' => 'border-green-200 bg-green-50/70',
        'amber' => 'border-amber-200 bg-white',
        'red' => 'border-red-200 bg-white',
        default => 'border-gray-200 bg-white',
    };

    $labelClasses = match ($tone) {
        'green', 'green-soft' => 'text-brand-800',
        'amber' => 'text-amber-800',
        'red' => 'text-red-800',
        default => 'text-gray-700',
    };

    $valueClasses = match ($tone) {
        'green-soft' => 'text-brand-900',
        'red' => 'text-red-800',
        default => 'text-gray-900',
    };
@endphp

<div {{ $attributes->class(['rounded-xl border p-5 shadow-sm', $toneClasses]) }}>
    <p class="text-xs font-semibold uppercase tracking-wide {{ $labelClasses }}">
        {{ $label }}
    </p>
    <p class="mt-2 text-2xl font-bold {{ $valueClasses }}">
        {{ $value }}
    </p>
    @if ($subtitle)
        <p class="mt-1 text-xs text-gray-600">
            {{ $subtitle }}
        </p>
    @endif
</div>
