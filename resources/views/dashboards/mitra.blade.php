@extends('layouts.app')

@section('title', 'Dashboard Mitra')

@section('content')
    <div class="space-y-6">
        <x-page-header
            title="Dashboard Mitra"
            :subtitle="'Selamat datang, ' . $user->name . ' (Role: ' . $user->role . ' · Tipe: ' . ($user->mitra_type === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi') . ').'"
            :breadcrumbs="[['label' => 'Dashboard Mitra']]"
        >
            <x-slot:actions>
                <x-button variant="primary" :href="route('mitra.donations.index')">
                    Lihat Semua Donasi
                </x-button>
                <x-button variant="secondary" :href="route('mitra.claims.index')">
                    Riwayat Klaim
                </x-button>
            </x-slot:actions>
        </x-page-header>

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
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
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
                                    <div class="flex items-center gap-2">
                                        <x-status-badge status="menunggu" label="Menunggu Jemput" />
                                        @if ($claim->distance_km !== null)
                                            <span class="text-xs font-semibold text-gray-700">
                                                {{ number_format((float) $claim->distance_km, 2) }} km
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-base font-bold text-gray-900">
                                        {{ $donation?->menu_name ?? 'Donasi #' . $claim->food_donation_id }}
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        @if ($donation)
                                            {{ $donation->portions }} porsi · {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}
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
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card label="Klaim Selesai" :value="$summary['selesai'] ?? 0" tone="green" icon="check" />
            <x-stat-card label="Klaim Menunggu" :value="$summary['menunggu'] ?? 0" tone="amber" icon="clock" />
            <x-stat-card label="Klaim Ditolak" :value="$summary['ditolak'] ?? 0" tone="red" icon="x" />
        </div>
    </div>
@endsection
