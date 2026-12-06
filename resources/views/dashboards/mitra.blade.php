@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Dashboard Mitra')

@section('content')
    @php
        $donasiMendesak = $nearestDonations->getCollection()
            ->where('status', 'tersedia')
            ->filter(fn ($donation): bool => $foodSafetyService->sisaMenitAmbil($donation) < 30)
            ->values();
        $jumlahMenunggu = (int) ($summary['menunggu'] ?? 0);
    @endphp

    <div class="space-y-6">
        <x-page-header
            title="Dashboard Mitra"
            :subtitle="'Selamat datang, ' . $user->name . ' · ' . $user->role_label . '.'"
        >
            <x-slot:actions>
                <x-button variant="glass-primary" :href="route('mitra.donations.index')">
                    Lihat Semua Donasi
                </x-button>
                <x-button variant="glass" :href="route('mitra.claims.index')">
                    Riwayat Klaim
                </x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Peringatan Terpisah Jika Ada Donasi Tersedia dengan Sisa Waktu di Bawah 30 Menit --}}
        @if ($donasiMendesak->isNotEmpty())
            <x-alert type="error" title="Segera klaim: Donasi hampir melewati batas waktu">
                Ada @angka($donasiMendesak->count()) donasi tersedia di dekat Anda dengan sisa waktu di bawah 30 menit:
                {{ $donasiMendesak->pluck('menu_name')->join(', ') }}.
            </x-alert>
        @endif

        {{-- Bagian 1: Donasi Terdekat di Paling Atas --}}
        <section aria-labelledby="heading-donasi-terdekat" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 id="heading-donasi-terdekat" class="text-base sm:text-lg font-bold text-gray-900">
                        Donasi Terdekat untuk Anda
                    </h2>
                    <p class="text-xs text-gray-600">
                        Diurutkan berdasarkan jarak terdekat ke lokasi organisasi Anda.
                    </p>
                </div>
                <a href="{{ route('mitra.donations.index') }}" class="text-sm font-semibold text-brand-700 hover:underline shrink-0">
                    Lihat Semua &rarr;
                </a>
            </div>

            @if ($nearestDonations->isEmpty())
                <x-empty-state
                    title="Belum ada donasi tersedia di dekat Anda"
                    description="Saat ini belum ada donasi aktif yang sesuai dengan tipe kemitraan Anda. Periksa kembali beberapa saat lagi."
                >
                    <x-button variant="secondary" :href="route('mitra.donations.index')">
                        Muat Ulang Daftar
                    </x-button>
                </x-empty-state>
            @else
                <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach ($nearestDonations as $donation)
                        <x-donation-card
                            :donation="$donation"
                            :food-safety-service="$foodSafetyService"
                            mode="mitra"
                        />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Bagian 2: Status Klaim Aktif (Menunggu Serah Terima) --}}
        <section aria-labelledby="heading-klaim-aktif" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 id="heading-klaim-aktif" class="text-base sm:text-lg font-bold text-gray-900">
                    Status Klaim Aktif
                </h2>
                <a href="{{ route('mitra.claims.index') }}" class="text-sm font-semibold text-brand-700 hover:underline shrink-0">
                    Kelola Riwayat Klaim &rarr;
                </a>
            </div>

            @if ($activeClaims->isEmpty())
                <x-card padding="p-5" class="bg-cream-100/70">
                    <p class="text-sm text-gray-700">
                        Tidak ada klaim yang sedang menunggu penjemputan saat ini.
                    </p>
                </x-card>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($activeClaims as $claim)
                        @php
                            $donation = $claim->foodDonation;
                        @endphp
                        <x-card padding="p-5" hover>
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge status="menunggu" label="Menunggu Jemput" />
                                        @if ($claim->distance_km !== null)
                                            <span class="text-xs font-semibold text-gray-700">
                                                {{ Angka::format($claim->distance_km, 2) }} km
                                            </span>
                                        @endif
                                        <span class="text-xs text-gray-500">· {{ $claim->claimed_at->locale('id')->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-base font-bold text-gray-900">
                                        {{ $donation?->menu_name ?? 'Donasi #' . $claim->food_donation_id }}
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        @if ($donation)
                                            @angka($donation->portions) porsi · {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}
                                        @endif
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('mitra.claims.complete', $claim) }}" class="shrink-0">
                                    @csrf
                                    <x-button variant="primary" size="sm" type="submit" class="w-full sm:w-auto" loading-text="Memproses...">
                                        Tandai Selesai
                                    </x-button>
                                </form>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Bagian 3: Ringkasan Total Klaim --}}
        <div data-stagger-group class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card data-stagger-item label="Klaim Selesai" :value="Angka::format($summary['selesai'] ?? 0)" tone="green" icon="check" />
            <x-stat-card
                data-stagger-item
                label="Klaim Menunggu"
                :value="Angka::format($jumlahMenunggu)"
                :tone="$jumlahMenunggu > 0 ? 'amber' : 'neutral'"
                icon="clock"
            />
            <x-stat-card data-stagger-item label="Klaim Ditolak" :value="Angka::format($summary['ditolak'] ?? 0)" tone="neutral" icon="x" />
        </div>
    </div>
@endsection
