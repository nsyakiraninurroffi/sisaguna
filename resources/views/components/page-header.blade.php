@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->class(['mb-6 space-y-2']) }}>
    @if (count($breadcrumbs) > 0)
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-gray-600">
            @foreach ($breadcrumbs as $crumb)
                @if (! $loop->first)
                    <span aria-hidden="true" class="text-cream-300">/</span>
                @endif
                @if (! empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}" class="hover:text-brand-800 hover:underline">
                        {{ $crumb['label'] }}
                    </a>
                @else
                    <span class="text-gray-800 font-semibold">{{ $crumb['label'] }}</span>
                @endif
            @endforeach
        </nav>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-brand-900 sg-vt-page-title">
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
