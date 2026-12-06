@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <div class="space-y-6">
        <x-page-header
            title="Dashboard PIC Sekolah"
            :subtitle="'Selamat datang, ' . $user->name . ' · ' . $user->role_label . '. Catat surplus ompreng MBG segera setelah jam makan siswa selesai.'"
        />

        {{-- Peringatan Terpisah Jika Ada Donasi Tersedia dengan Sisa Waktu di Bawah 30 Menit --}}
        @if ($donasiMendesak->isNotEmpty())
            <x-alert type="error" title="Perlu tindakan segera: Donasi hampir melewati batas waktu">
                Ada @angka($donasiMendesak->count()) donasi berstatus <strong>Tersedia</strong> dengan sisa waktu di bawah 30 menit:
                {{ $donasiMendesak->pluck('menu_name')->join(', ') }}. Segera koordinasikan penjemputan atau pantau statusnya.
            </x-alert>
        @endif

        {{-- Aksi Utama PIC: Tombol Besar Catat Sisa MBG --}}
        <x-card padding="p-6 sm:p-8" class="border-brand-200 bg-gradient-to-br from-brand-50 via-white to-cream-50">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                <div class="max-w-xl">
                    <span class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-900">
                        {{ $user->role_label }}
                    </span>
                    <h2 class="mt-3 text-xl sm:text-2xl font-bold text-gray-900">
                        Ada surplus ompreng MBG hari ini?
                    </h2>
                    <p class="mt-1.5 text-sm text-gray-700 leading-relaxed">
                        Catat kondisi dan jam matang dalam kurang dari 30 detik agar mitra terdekat dapat segera menjemput sebelum batas waktu aman berakhir.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <x-button variant="glass-primary" size="lg" :href="route('pic.donations.create')">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                        </svg>
                        <span>Catat sisa MBG</span>
                    </x-button>
                    <x-button variant="glass" size="lg" :href="route('pic.donations.index')">
                        Lihat Semua Donasi
                    </x-button>
                </div>
            </div>
        </x-card>

        {{-- Ringkasan Angka Donasi PIC --}}
        @php
            $jumlahTersedia = (int) ($summary['per_status']['tersedia'] ?? 0);
        @endphp
        <div data-stagger-group class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <x-stat-card data-stagger-item label="Total Porsi" :value="Angka::format($summary['total_porsi'])" tone="green-soft" />
            <x-stat-card
                data-stagger-item
                label="Tersedia"
                :value="Angka::format($jumlahTersedia)"
                :tone="$jumlahTersedia > 0 ? 'emphasis' : 'neutral'"
                :badge="$jumlahTersedia > 0 ? 'Aktif' : null"
            />
            <x-stat-card data-stagger-item label="Diklaim" :value="Angka::format($summary['per_status']['diklaim'] ?? 0)" />
            <x-stat-card data-stagger-item label="Selesai" :value="Angka::format($summary['per_status']['selesai'] ?? 0)" tone="green" />
            <x-stat-card data-stagger-item label="Ditolak" :value="Angka::format($summary['per_status']['ditolak'] ?? 0)" tone="neutral" />
            <x-stat-card data-stagger-item label="Kedaluwarsa" :value="Angka::format($summary['per_status']['kedaluwarsa'] ?? 0)" tone="neutral" />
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
                <div data-stagger-group class="space-y-3">
                    @foreach ($summary['terbaru'] as $donation)
                        @php
                            $waktuRelatif = $donation->created_at?->locale('id')->diffForHumans() ?? '-';
                            $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
                            $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
                            $warnaIndikator = $sisaMenit <= 0 || $sisaMenit < 30
                                ? 'border-red-200 bg-red-50 text-red-800'
                                : ($sisaMenit < 90 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-brand-200 bg-brand-50 text-brand-800');
                            $warnaTitik = $sisaMenit <= 0 || $sisaMenit < 30
                                ? 'bg-red-600'
                                : ($sisaMenit < 90 ? 'bg-amber-500' : 'bg-brand-600');
                        @endphp
                        <a
                            href="{{ route('pic.donations.show', $donation) }}"
                            data-stagger-item
                            class="group sg-transition flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-cream-200 bg-cream-50/60 p-4 hover:border-brand-400 hover:bg-brand-50/40"
                        >
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-bold text-gray-900 group-hover:text-brand-800">
                                        {{ $donation->menu_name }}
                                    </p>
                                    <span class="text-xs text-gray-500">· {{ $waktuRelatif }}</span>
                                </div>
                                <p class="text-xs text-gray-600">
                                    <span class="font-semibold text-gray-800">@angka($donation->portions) porsi</span>
                                    · Jalur: {{ $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($donation->status === 'tersedia')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $warnaIndikator }}">
                                        <span class="h-2 w-2 rounded-full {{ $warnaTitik }}" aria-hidden="true"></span>
                                        <span
                                            class="js-countdown"
                                            data-deadline="{{ $batasAmbil->toIso8601String() }}"
                                        >
                                            {{ $sisaMenit > 0 ? Angka::format($sisaMenit) . ' menit' : 'Waktu habis' }}
                                        </span>
                                    </span>
                                @endif
                                <x-status-badge :status="$donation->status" />
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 group-hover:text-brand-800 group-hover:translate-x-0.5 sg-transition" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
