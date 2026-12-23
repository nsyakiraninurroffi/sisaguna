@props(['menu' => [], 'aksi' => true, 'kembali' => false])

{{-- Header kaca untuk halaman publik (beranda dan login) --}}
<header class="sg-header">
    <div class="sg-header-inner">
        <div class="sg-header-bg sg-vt-header glass glass-thin" aria-hidden="true"></div>
        <a href="{{ route('home') }}" class="sg-header-logo inline-flex min-h-11 min-w-0 items-center rounded-xl" aria-label="{{ config('app.name', 'SisaGuna') }} Sisa MBG, jadi guna. Ke beranda">
            <x-brand.logo size="sm" :tagline="true" />
        </a>

        @if (count($menu))
            <nav aria-label="Menu publik" class="col-start-2 hidden items-center justify-self-center gap-1 text-sm font-semibold text-brand-800 lg:flex">
                @foreach ($menu as $href => $label)
                    <a href="{{ $href }}" class="sg-transition inline-flex min-h-[44px] items-center rounded-full px-3.5 hover:bg-brand-50">{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <div class="sg-header-user flex shrink-0 items-center gap-2">
            <x-theme-switcher variant="button" />
            @if ($kembali)
                <x-button variant="secondary" :href="route('home')">&larr; Beranda</x-button>
            @elseif ($aksi)
                <x-button variant="primary" :href="route('login')">Masuk</x-button>
            @endif
        </div>
    </div>
</header>
