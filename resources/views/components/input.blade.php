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

<div data-input-wrap>
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-brand-900">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @elseif ($optional)
            <span class="font-normal text-gray-600">(Opsional)</span>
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
                'sg-transition mt-1.5 block w-full rounded-[var(--radius-control)] border bg-white/92 px-3.5 py-2.5 text-sm text-brand-900 placeholder:text-gray-500 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20',
                $hasError ? 'border-red-600' : 'border-cream-300',
            ]) }}
        >{{ old($name, $value) }}</textarea>
    @elseif ($type === 'password')
        <div class="relative mt-1.5">
            <input
                id="{{ $inputId }}"
                name="{{ $name }}"
                type="password"
                @required($required)
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                {{ $attributes->class([
                    'sg-transition block w-full min-h-[46px] rounded-[var(--radius-control)] border bg-white/92 pl-3.5 pr-12 py-2.5 text-sm text-brand-900 placeholder:text-gray-500 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20',
                    $hasError ? 'border-red-600' : 'border-cream-300',
                ]) }}
            >
            <button
                type="button"
                data-password-toggle
                aria-controls="{{ $inputId }}"
                aria-pressed="false"
                aria-label="Tampilkan kata sandi"
                class="sg-transition absolute inset-y-0 right-0 flex items-center justify-center w-11 text-gray-600 hover:text-brand-800 rounded-r-[var(--radius-control)] cursor-pointer"
            >
                <svg data-eye-show class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <svg data-eye-hide class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
            </button>
        </div>
    @else
        <div class="relative mt-1.5">
            <input
                id="{{ $inputId }}"
                name="{{ $name }}"
                type="{{ $type }}"
                @if ($type !== 'file')
                    value="{{ old($name, $value) }}"
                @endif
                @required($required)
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                {{ $attributes->class([
                    $type === 'file'
                        ? 'block w-full min-h-[44px] text-sm text-gray-700 file:mr-3 file:min-h-[44px] file:rounded-[var(--radius-control)] file:border file:border-cream-300 file:bg-cream-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-800 hover:file:bg-brand-50'
                        : 'sg-transition block w-full min-h-[46px] rounded-[var(--radius-control)] border bg-white/92 pl-3.5 pr-10 py-2.5 text-sm text-brand-900 placeholder:text-gray-500 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20',
                    $hasError && $type !== 'file' ? 'border-red-600' : ($type !== 'file' ? 'border-cream-300' : ''),
                ]) }}
            >
            @if ($type !== 'file' && ! in_array($type, ['date', 'datetime-local', 'time'], true))
                <span
                    data-valid-indicator
                    aria-hidden="true"
                    class="sg-transition pointer-events-none absolute inset-y-0 right-3 flex items-center text-brand-700 opacity-0 scale-75"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                    </svg>
                </span>
            @endif
        </div>
    @endif

    @if ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs text-gray-600 leading-relaxed">
            {{ $hint }}
        </p>
    @endif

    @error($name)
        <p id="{{ $inputId }}-error" role="alert" class="sg-error-msg mt-1.5 text-xs font-semibold text-red-700">
            {{ $message }}
        </p>
    @enderror
</div>
