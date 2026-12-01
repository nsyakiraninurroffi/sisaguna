@props([
    'type' => 'info',
    'title' => null,
])

@php
    $styles = match ($type) {
        'success' => 'border-green-300 bg-green-50 text-green-900',
        'error' => 'border-red-300 bg-red-50 text-red-900',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-900',
        default => 'border-gray-300 bg-gray-50 text-gray-900',
    };

    $roleAttr = in_array($type, ['error', 'warning'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $roleAttr }}" {{ $attributes->class(['rounded-xl border p-4 text-sm', $styles]) }}>
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif
    <div @class(['mt-1' => $title])>
        {{ $slot }}
    </div>
</div>
