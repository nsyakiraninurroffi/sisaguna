@props(['homeRoute' => 'home'])

{{--
    Footer kaca ringkas dengan tautan navigasi dan kode sumber (alamat repositori diatur di config/sisaguna.php).
--}}
<footer {{ $attributes->class(['glass-card rounded-[var(--radius-panel)] px-5 py-4 sm:px-6']) }}>
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <x-brand.logo size="sm" :tagline="true" />

        <nav aria-label="Tautan footer" class="flex flex-wrap gap-x-5 text-sm font-semibold text-brand-800">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center hover:underline">Beranda</a>
            @auth
                <a href="{{ route($homeRoute) }}" class="inline-flex min-h-[44px] items-center hover:underline">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center hover:underline">Masuk</a>
            @endauth
            @if (config('sisaguna.repositori'))
                <a href="{{ config('sisaguna.repositori') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[44px] items-center hover:underline">Kode Sumber</a>
            @endif
        </nav>
    </div>

    <div class="mt-2 flex flex-col gap-1 border-t border-cream-200 pt-3 text-xs text-gray-700 sm:flex-row sm:items-center sm:justify-between">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'SisaGuna') }} &middot; Dibuat oleh <span class="font-semibold text-brand-900">Nesya Kirani Nurroffi</span></p>
        <p>Penyaluran pangan sekolah berbasis keamanan pangan BGN</p>
    </div>
</footer>
