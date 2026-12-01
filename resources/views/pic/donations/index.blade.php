@extends('layouts.app')

@section('title', 'Daftar Donasi Saya')

@section('content')
    <x-page-header
        title="Daftar Donasi Saya"
        subtitle="Pantau status penyaluran dan sisa waktu pengambilan makanan yang Anda catat."
    >
        <x-slot:actions>
            <x-button variant="primary" :href="route('pic.donations.create')">
                + Input Donasi
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($donations->isEmpty())
        <x-empty-state
            title="Belum ada donasi makanan"
            description="Anda belum mencatat sisa makanan MBG. Mulai input donasi pertama untuk menentukan jalur distribusi atau daur ulang secara otomatis."
        >
            <x-button variant="primary" :href="route('pic.donations.create')">
                Buat Donasi Pertama
            </x-button>
        </x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($donations as $donation)
                @php
                    $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
                    $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
                    $jenisLabel = ($donation->item_type ?? 'makanan_matang') === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
                    $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Sisa waktu aman';
                    $warnaSisa = $sisaMenit <= 0
                        ? 'text-red-700'
                        : ($sisaMenit < 30 ? 'text-amber-800' : 'text-brand-700');
                @endphp

                <x-card as="article">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$donation->status" />
                                <x-status-badge :status="$donation->route" />
                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                                    {{ $jenisLabel }}
                                </span>
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                <a href="{{ route('pic.donations.show', $donation) }}" class="hover:text-brand-700">
                                    {{ $donation->menu_name }}
                                </a>
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs sm:text-sm text-gray-600">
                                <span>{{ $donation->portions }} porsi</span>
                                <span>Kondisi: {{ ucfirst($donation->food_condition) }}</span>
                                @if (($donation->item_type ?? 'makanan_matang') === 'kemasan' && $donation->expiry_date)
                                    <span>Kedaluwarsa: {{ $donation->expiry_date->format('d/m/Y') }}</span>
                                @elseif ($donation->cooked_at)
                                    <span>Matang: {{ $donation->cooked_at->format('d/m/Y H:i') }} WIB</span>
                                @else
                                    <span>Disajikan: {{ $donation->served_at->format('d/m/Y H:i') }} WIB</span>
                                @endif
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
                            </div>

                            <x-button variant="secondary" :href="route('pic.donations.show', $donation)">
                                Detail
                            </x-button>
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
