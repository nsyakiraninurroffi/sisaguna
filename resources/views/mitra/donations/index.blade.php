@extends('layouts.app')

@section('title', 'Donasi Tersedia')

@section('content')
    <x-page-header
        title="Donasi Tersedia"
        :subtitle="'Menampilkan donasi jalur ' . (auth()->user()->mitra_type === 'daur_ulang' ? 'daur ulang' : 'distribusi') . ' yang masih dalam batas pengambilan, diurutkan terdekat.'"
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('mitra.claims.index')">
                Riwayat Klaim Saya
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if ($donations->isEmpty())
        <x-empty-state
            title="Belum ada donasi tersedia saat ini"
            description="Saat ini belum ada donasi aktif yang sesuai dengan tipe kemitraan Anda. Silakan periksa kembali secara berkala atau cek riwayat klaim Anda."
        >
            <x-button variant="primary" :href="route('mitra.claims.index')">
                Lihat Riwayat Klaim
            </x-button>
        </x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($donations as $donation)
                @php
                    $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
                    $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
                    $jenisLabel = ($donation->item_type ?? 'makanan_matang') === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
                    $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Batas aman';
                    $warnaSisa = $sisaMenit <= 0
                        ? 'text-red-700'
                        : ($sisaMenit < 30 ? 'text-amber-800' : 'text-brand-700');
                @endphp

                <x-card as="article">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$donation->route" />
                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                                    {{ $jenisLabel }}
                                </span>
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                {{ $donation->menu_name }}
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs sm:text-sm text-gray-600">
                                <span class="font-medium text-gray-900">{{ $donation->portions }} porsi</span>
                                <span>
                                    Jarak:
                                    @if ($donation->distance_km !== null)
                                        <span class="font-semibold text-gray-900">{{ number_format((float) $donation->distance_km, 2) }} km</span>
                                    @else
                                        <span>-</span>
                                    @endif
                                </span>
                                <span>Asal: {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                            </div>
                        </div>

                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-3 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100 shrink-0">
                            <div class="text-left md:text-right">
                                <p class="text-xs text-gray-600">{{ $labelBatas }}</p>
                                <p
                                    class="text-sm font-semibold js-countdown {{ $warnaSisa }}"
                                    data-deadline="{{ $batasAmbil->toIso8601String() }}"
                                >
                                    {{ $sisaMenit > 0 ? $sisaMenit . ' menit' : 'Waktu habis' }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    Hingga {{ $batasAmbil->format('d/m/Y H:i') }} WIB
                                </p>
                            </div>

                            <form method="POST" action="{{ route('mitra.donations.claim', $donation) }}">
                                @csrf
                                <x-button variant="primary" type="submit" loading-text="Memproses...">
                                    Klaim
                                </x-button>
                            </form>
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>

        @if ($donations->hasPages())
            <div class="mt-6">
                {{ $donations->links() }}
            </div>
        @endif
    @endif
@endsection
