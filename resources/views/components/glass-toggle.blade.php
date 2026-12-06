@props([
    'name' => null,
    'id' => null,
    'label',
    'description' => null,
    'checked' => false,
    'disabled' => false,
    'onLabel' => 'Aktif',
    'offLabel' => 'Nonaktif',
])

@php
    $toggleId = $id ?? ($name ? 'toggle-'.$name : 'toggle-'.uniqid());
    $isChecked = filter_var($checked, FILTER_VALIDATE_BOOLEAN);
    $isDisabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $descriptionId = $description ? $toggleId.'-desc' : null;
@endphp

<div {{ $attributes->only('class')->class(['inline-flex flex-col']) }}>
    <label
        for="{{ $toggleId }}"
        data-glass-toggle-label
        data-on-label="{{ $onLabel }}"
        data-off-label="{{ $offLabel }}"
        @if ($isDisabled) data-disabled="true" @endif
        class="sg-switch-label justify-between w-full"
    >
        <span class="min-w-0 flex-1 pr-2">
            <span class="block text-sm font-semibold text-brand-900 leading-snug">
                {{ $label }}
            </span>
            @if ($description)
                <span id="{{ $descriptionId }}" class="mt-0.5 block text-xs font-medium text-brand-800 leading-relaxed">
                    {{ $description }}
                </span>
            @endif
        </span>

        <span class="inline-flex items-center gap-2.5 shrink-0">
            <input
                type="checkbox"
                role="switch"
                id="{{ $toggleId }}"
                @if ($name) name="{{ $name }}" @endif
                value="1"
                @checked($isChecked)
                @disabled($isDisabled)
                aria-checked="{{ $isChecked ? 'true' : 'false' }}"
                @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
                {{ $attributes->except(['class', 'name', 'id', 'checked', 'disabled'])->merge(['class' => 'sg-switch-input']) }}
            >

            <span class="sg-switch-track" aria-hidden="true">
                <span class="sg-switch-knob">
                    <svg class="sg-switch-check" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                    </svg>
                </span>
            </span>

            <span
                data-toggle-state-text
                class="min-w-[54px] text-xs font-bold text-brand-900"
            >
                {{ $isChecked ? $onLabel : $offLabel }}
            </span>
        </span>
    </label>
</div>
