@props([
    'as' => 'div',
    'padding' => 'p-5 sm:p-6',
])

<{{ $as }} {{ $attributes->class(['rounded-xl border border-gray-200 bg-white shadow-sm', $padding]) }}>
    {{ $slot }}
</{{ $as }}>
