@props([
    'type' => 'info',
    'title' => null,
])

@php
    $styles = match ($type) {
        'success' => 'border-brand-200 bg-brand-50 text-brand-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
        'warning' => 'border-accent-200 bg-accent-50 text-accent-800',
        default => 'border-cream-300 bg-cream-100 text-gray-900',
    };

    $roleAttr = in_array($type, ['error', 'warning'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $roleAttr }}" {{ $attributes->class(['rounded-[var(--radius-card)] border p-4 text-sm', $styles]) }}>
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif
    <div @class(['mt-1' => $title])>
        {{ $slot }}
    </div>
</div>
