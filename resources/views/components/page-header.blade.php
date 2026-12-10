@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->class(['mb-6 space-y-2']) }}>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-brand-900">
                {{ $title }}
            </h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-gray-600 leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if (isset($actions))
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
