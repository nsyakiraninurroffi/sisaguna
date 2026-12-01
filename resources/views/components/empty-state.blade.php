@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class(['rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm']) }}>
    <div class="mx-auto mb-3 inline-flex h-11 w-11 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7.5 12 3 4 7.5m16 0v9L12 21l-8-4.5v-9m16 0L12 12m0 0L4 7.5m8 4.5v9" />
        </svg>
    </div>

    <h2 class="text-lg font-semibold text-gray-900">
        {{ $title }}
    </h2>

    @if ($description)
        <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
            {{ $description }}
        </p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-6">
            {{ $slot }}
        </div>
    @endif
</div>
