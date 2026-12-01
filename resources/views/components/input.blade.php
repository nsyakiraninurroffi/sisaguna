@props([
    'name',
    'label',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'optional' => false,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = collect([
        $hint ? $inputId.'-hint' : null,
        $hasError ? $inputId.'-error' : null,
    ])->filter()->implode(' ');
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-medium text-gray-800">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @elseif ($optional)
            <span class="font-normal text-gray-500">(Opsional)</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            @required($required)
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->class([
                'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-500 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20',
                $hasError ? 'border-red-600' : 'border-gray-300',
            ]) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type !== 'password' && $type !== 'file')
                value="{{ old($name, $value) }}"
            @endif
            @required($required)
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->class([
                $type === 'file'
                    ? 'mt-1.5 block w-full min-h-[44px] text-sm text-gray-700 file:mr-3 file:min-h-[44px] file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-800 hover:file:bg-brand-100'
                    : 'mt-1.5 block w-full min-h-[44px] rounded-lg border bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-500 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20',
                $hasError && $type !== 'file' ? 'border-red-600' : ($type !== 'file' ? 'border-gray-300' : ''),
            ]) }}
        >
    @endif

    @if ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs text-gray-600">
            {{ $hint }}
        </p>
    @endif

    @error($name)
        <p id="{{ $inputId }}-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">
            {{ $message }}
        </p>
    @enderror
</div>
