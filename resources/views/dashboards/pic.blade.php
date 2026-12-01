@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <div class="space-y-6">
        <x-page-header
            title="Dashboard PIC Sekolah"
            :subtitle="'Selamat datang, ' . $user->name . ' (Role: ' . $user->role . '). Catat sisa MBG segera setelah jam makan siswa selesai.'"
            :breadcrumbs="[['label' => 'Dashboard PIC']]"
        />

        {{-- Aksi Utama PIC: Tombol Besar Catat Sisa MBG --}}
        <x-card padding="p-6 sm:p-8" class="border-brand-200 bg-gradient-to-br from-brand-50 via-white to-cream-50">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                <div class="max-w-xl">
                    <span class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-900">
                        Role: {{ $user->role }}
                    </span>
                    <h2 class="mt-3 text-xl sm:text-2xl font-bold text-gray-900">
                        Ada sisa ompreng MBG hari ini?
                    </h2>
                    <p class="mt-1.5 text-sm text-gray-700 leading-relaxed">
                        Catat kondisi dan jam matang dalam kurang dari 30 detik agar mitra terdekat dapat segera menjemput sebelum batas 4 jam.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <x-button variant="primary" size="lg" :href="route('pic.donations.create')" class="shadow-sm">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                        </svg>
                        <span>Catat sisa MBG</span>
                    </x-button>
                    <x-button variant="secondary" size="lg" :href="route('pic.donations.index')">
                        Lihat Semua Donasi
                    </x-button>
                </div>
            </div>
        </x-card>

        {{-- Ringkasan Angka Donasi PIC --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <x-stat-card label="Total Porsi" :value="number_format($summary['total_porsi'])" tone="green-soft" />
            <x-stat-card label="Tersedia" :value="$summary['per_status']['tersedia'] ?? 0" tone="green" />
            <x-stat-card label="Diklaim" :value="$summary['per_status']['diklaim'] ?? 0" />
            <x-stat-card label="Selesai" :value="$summary['per_status']['selesai'] ?? 0" tone="green" />
            <x-stat-card label="Ditolak" :value="$summary['per_status']['ditolak'] ?? 0" tone="red" />
            <x-stat-card label="Kedaluwarsa" :value="$summary['per_status']['kedaluwarsa'] ?? 0" />
        </div>

        {{-- Daftar 5 Donasi Terbaru --}}
        <x-card padding="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-base sm:text-lg font-bold text-gray-900">
                    5 Donasi Terbaru
                </h2>
                <a href="{{ route('pic.donations.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">
                    Lihat Semua &rarr;
                </a>
            </div>

            @if ($summary['terbaru']->isEmpty())
                <x-empty-state
                    title="Belum ada donasi yang Anda catat"
                    description="Tekan tombol Catat sisa MBG di atas untuk mencatat donasi makanan pertama dari sekolah Anda."
                />
            @else
                <div class="space-y-3">
                    @foreach ($summary['terbaru'] as $donation)
                        <a
                            href="{{ route('pic.donations.show', $donation) }}"
                            class="sg-transition flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-cream-200 bg-cream-50/60 p-4 hover:border-brand-300 hover:bg-brand-50/40"
                        >
                            <div class="min-w-0 space-y-1">
                                <p class="truncate text-sm font-bold text-gray-900">
                                    {{ $donation->menu_name }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    <span class="font-semibold text-gray-800">{{ $donation->portions }} porsi</span>
                                    · Jalur: {{ $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-status-badge :status="$donation->route" />
                                <x-status-badge :status="$donation->status" />
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
