@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class(['rounded-[var(--radius-card)] border border-dashed border-cream-300 bg-white p-8 sm:p-12 text-center shadow-[var(--shadow-card)]']) }}>
    {{-- Ilustrasi SVG inline ramah guru dan pengurus panti --}}
    <div data-empty-svg class="mx-auto mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 border border-brand-100 text-brand-700" aria-hidden="true">
        <svg class="h-9 w-9" viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="20" fill="#dff2e5" />
            <path d="M13 26c0 5.5 4.9 10 11 10s11-4.5 11-10H13Z" fill="#ffffff" stroke="#165b3c" stroke-width="2.2" stroke-linejoin="round" />
            <path d="M11 26h26" stroke="#165b3c" stroke-width="2.2" stroke-linecap="round" />
            <path d="M24 12c3 1.5 4.5 4 4.5 6.5 0 2.5-2 4-4.5 4s-4.5-1.5-4.5-4C19.5 16 21 13.5 24 12Z" fill="#ea6c1e" fill-opacity="0.2" stroke="#d4550d" stroke-width="1.8" />
        </svg>
    </div>

    <h2 class="text-lg font-bold text-gray-900">
        {{ $title }}
    </h2>

    @if ($description)
        <p class="mt-2 mx-auto max-w-md text-sm text-gray-600 leading-relaxed">
            {{ $description }}
        </p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-6">
            {{ $slot }}
        </div>
    @endif
</div>
