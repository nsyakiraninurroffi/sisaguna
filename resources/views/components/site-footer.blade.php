@props(['homeRoute' => 'home'])

{{--
    Footer kaca. TODO: tambahkan tautan GitHub, kontak, atau kebijakan privasi bila sudah tersedia.
--}}
<footer {{ $attributes->class(['glass-card rounded-[var(--radius-panel)] px-5 py-6 sm:px-8 sm:py-7']) }}>
    <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
        <div class="max-w-sm space-y-3">
            <x-brand.logo size="sm" :tagline="true" />
            <p class="text-xs leading-relaxed text-gray-700">
                Menyalurkan sisa makanan MBG yang masih aman kepada yang membutuhkan, dan mengolah sisanya menjadi pakan atau kompos.
            </p>
        </div>

        <nav aria-label="Tautan footer" class="flex flex-wrap gap-x-6 gap-y-1 text-sm font-semibold text-brand-800">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center hover:underline">Beranda</a>
            @auth
                <a href="{{ route($homeRoute) }}" class="inline-flex min-h-[44px] items-center hover:underline">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center hover:underline">Masuk</a>
            @endauth
        </nav>
    </div>

    <div class="mt-5 flex flex-col gap-1 border-t border-cream-200 pt-4 text-xs text-gray-700 sm:flex-row sm:items-center sm:justify-between">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'SisaGuna') }} &middot; Dibuat oleh <span class="font-semibold text-brand-900">Nesya Kirani Nurroffi</span></p>
        <p>Penyaluran pangan sekolah berbasis keamanan pangan BGN</p>
    </div>
</footer>
