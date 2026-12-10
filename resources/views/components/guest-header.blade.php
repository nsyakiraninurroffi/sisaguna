@props(['menu' => [], 'aksi' => true, 'kembali' => false])

{{-- Header kaca untuk halaman publik (beranda dan login) --}}
<header class="sg-header glass glass-thin sg-vt-header">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="min-w-0 rounded-xl" aria-label="{{ config('app.name', 'SisaGuna') }}, ke beranda">
            <x-brand.logo size="sm" :tagline="true" />
        </a>

        @if (count($menu))
            <nav aria-label="Menu publik" class="hidden items-center gap-1 text-sm font-semibold text-brand-800 lg:flex">
                @foreach ($menu as $href => $label)
                    <a href="{{ $href }}" class="sg-transition inline-flex min-h-[44px] items-center rounded-full px-3.5 hover:bg-brand-50">{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <div class="flex shrink-0 items-center gap-2">
            <x-theme-switcher variant="button" />
            @if ($kembali)
                <x-button variant="secondary" :href="route('home')">&larr; Beranda</x-button>
            @elseif ($aksi)
                <x-button variant="primary" :href="route('login')">Masuk</x-button>
            @endif
        </div>
    </div>
</header>
