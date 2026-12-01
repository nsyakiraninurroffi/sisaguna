@props([
    'label',
    'value',
    'subtitle' => null,
    'tone' => 'neutral',
    'icon' => null,
    'badge' => null,
])

@php
    $toneClasses = match ($tone) {
        'emphasis' => 'border-2 border-brand-600 bg-brand-50 shadow-sm ring-2 ring-brand-600/10',
        'green' => 'border-brand-200 bg-white',
        'green-soft' => 'border-brand-200 bg-brand-50/75',
        'amber' => 'border-accent-200 bg-white',
        'red' => 'border-red-300 bg-red-50/70',
        default => 'border-cream-200 bg-white',
    };

    $iconBgClasses = match ($tone) {
        'emphasis' => 'bg-brand-700 text-white',
        'green', 'green-soft' => 'bg-brand-100 text-brand-700',
        'amber' => 'bg-accent-100 text-accent-700',
        'red' => 'bg-red-100 text-red-700',
        default => 'bg-cream-100 text-stone-700',
    };

    $labelClasses = match ($tone) {
        'emphasis', 'green', 'green-soft' => 'text-brand-800',
        'amber' => 'text-accent-800',
        'red' => 'text-red-800',
        default => 'text-gray-700',
    };

    $valueClasses = match ($tone) {
        'emphasis', 'green-soft' => 'text-brand-900',
        'red' => 'text-red-800',
        default => 'text-gray-900',
    };
@endphp

<div {{ $attributes->class(['rounded-[var(--radius-card)] border p-5 shadow-[var(--shadow-card)] flex items-start justify-between gap-3', $toneClasses]) }}>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-xs font-semibold uppercase tracking-wide {{ $labelClasses }}">
                {{ $label }}
            </p>
            @if ($badge)
                <span class="inline-flex items-center rounded-full bg-brand-700 px-2 py-0.5 text-[10px] font-bold text-white">
                    {{ $badge }}
                </span>
            @endif
        </div>
        <p class="mt-2 text-2xl font-bold tracking-tight {{ $valueClasses }}">
            {{ $value }}
        </p>
        @if ($subtitle)
            <p class="mt-1 text-xs text-gray-600 leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if ($icon)
        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $iconBgClasses }}" aria-hidden="true">
            @if ($icon === 'heart' || $icon === 'check')
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            @elseif ($icon === 'recycle')
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.989a.75.75 0 0 0-.75.75v4.242a.75.75 0 0 0 1.5 0v-2.43l.31.31a7 7 0 0 0 11.712-3.138.75.75 0 0 0-1.449-.39Zm1.06-7.173a.75.75 0 0 0-1.5 0v2.43l-.31-.31A7 7 0 0 0 2.85 9.51a.75.75 0 1 0 1.449.39 5.5 5.5 0 0 1 9.201-2.466l.312.311h-2.433a.75.75 0 0 0 0 1.5h4.243a.75.75 0 0 0 .75-.75V4.25Z" clip-rule="evenodd" />
                </svg>
            @elseif ($icon === 'clock')
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                </svg>
            @elseif ($icon === 'x')
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            @else
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m9-9H3" />
                </svg>
            @endif
        </span>
    @endif
</div>
