@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    @php
        $trenMingguan = $impact['tren_mingguan'] ?? [];
        $maxPorsi = 1;
        foreach ($trenMingguan as $minggu) {
            $maxPorsi = max($maxPorsi, (int) $minggu['tersalurkan'], (int) $minggu['didaur_ulang'], (int) $minggu['kedaluwarsa']);
        }
    @endphp

    <div class="space-y-6">
        <x-card padding="p-6 sm:p-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-brand-50 border border-brand-200 px-3 py-1 text-xs font-semibold text-brand-800">
                        Role: {{ $user->role }}
                    </span>

                    <h1 class="mt-3 text-xl sm:text-2xl font-bold text-gray-900">
                        Dashboard Dampak {{ config('app.name', 'SisaGuna') }}
                    </h1>

                    <p class="mt-1 text-sm text-gray-600">
                        Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-button variant="primary" :href="route('admin.mitra.index')">
                        Verifikasi Mitra
                    </x-button>
                    <x-button variant="secondary" :href="route('admin.logs.index')">
                        Lihat Log Aktivitas
                    </x-button>
                </div>
            </div>
        </x-card>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card
                label="Porsi Tersalurkan"
                :value="number_format($impact['total_porsi_tersalurkan']) . ' porsi'"
                :subtitle="'Estimasi ' . number_format($impact['estimasi_kg_tersalurkan'], 1) . ' kg (selesai jalur distribusi)'"
                tone="green"
            />

            <x-stat-card
                label="Porsi Didaur Ulang"
                :value="number_format($impact['total_porsi_didaur_ulang']) . ' porsi'"
                :subtitle="'Estimasi ' . number_format($impact['estimasi_kg_didaur_ulang'], 1) . ' kg (selesai jalur daur ulang)'"
                tone="amber"
            />

            <x-stat-card
                label="Porsi Kedaluwarsa"
                :value="number_format($impact['total_porsi_kedaluwarsa']) . ' porsi'"
                :subtitle="'Estimasi ' . number_format($impact['estimasi_kg_kedaluwarsa'], 1) . ' kg'"
                tone="neutral"
            />

            <x-stat-card
                label="Tingkat Penyelamatan"
                :value="number_format($impact['tingkat_penyelamatan'], 1) . '%'"
                :subtitle="number_format($impact['total_porsi_selesai']) . ' dari ' . number_format($impact['total_porsi']) . ' porsi (' . number_format($impact['total_donasi']) . ' donasi)'"
                tone="green-soft"
            />
        </div>

        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                        Tren Porsi 8 Minggu Terakhir
                    </h2>
                    <p class="text-xs text-gray-600">
                        Perbandingan porsi tersalurkan, didaur ulang, dan kedaluwarsa per minggu (asumsi {{ number_format($impact['berat_kg_per_porsi'], 1) }} kg/porsi).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-gray-800">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-green-700" aria-hidden="true"></span>
                        Tersalurkan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-amber-600" aria-hidden="true"></span>
                        Didaur Ulang
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-gray-500" aria-hidden="true"></span>
                        Kedaluwarsa
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <div class="min-w-[540px] grid grid-cols-8 gap-3 pt-4 border-t border-gray-100">
                    @foreach ($trenMingguan as $minggu)
                        @php
                            $hTersalurkan = $minggu['tersalurkan'] > 0 ? max(8, (int) round(($minggu['tersalurkan'] / $maxPorsi) * 100)) : 0;
                            $hDaurUlang = $minggu['didaur_ulang'] > 0 ? max(8, (int) round(($minggu['didaur_ulang'] / $maxPorsi) * 100)) : 0;
                            $hKedaluwarsa = $minggu['kedaluwarsa'] > 0 ? max(8, (int) round(($minggu['kedaluwarsa'] / $maxPorsi) * 100)) : 0;
                        @endphp

                        <div class="flex flex-col items-center">
                            <div class="w-full h-40 flex items-end justify-center gap-1 rounded-lg bg-gray-50 px-2 py-2 border border-gray-200" title="{{ $minggu['rentang'] }}">
                                <div class="w-3 rounded-t bg-green-700" style="height: {{ $hTersalurkan }}%;" title="Tersalurkan: {{ $minggu['tersalurkan'] }} porsi"></div>
                                <div class="w-3 rounded-t bg-amber-600" style="height: {{ $hDaurUlang }}%;" title="Didaur ulang: {{ $minggu['didaur_ulang'] }} porsi"></div>
                                <div class="w-3 rounded-t bg-gray-500" style="height: {{ $hKedaluwarsa }}%;" title="Kedaluwarsa: {{ $minggu['kedaluwarsa'] }} porsi"></div>
                            </div>
                            <p class="mt-2 text-xs font-semibold text-gray-800">{{ $minggu['label'] }}</p>
                            <p class="text-[11px] text-gray-600">
                                {{ $minggu['tersalurkan'] }}/{{ $minggu['didaur_ulang'] }}/{{ $minggu['kedaluwarsa'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-card>

        <x-card>
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                Ekspor Laporan CSV
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Unduh seluruh riwayat donasi beserta mitra dan jarak dalam format CSV (UTF-8 untuk Excel).
            </p>

            @if ($errors->any())
                <x-alert type="error" class="mt-4">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form method="GET" action="{{ route('admin.reports.export') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <x-input
                    name="start_date"
                    label="Tanggal Mulai"
                    type="date"
                />

                <x-input
                    name="end_date"
                    label="Tanggal Akhir"
                    type="date"
                />

                <div>
                    <x-button variant="primary" type="submit" class="w-full" loading-text="Memproses...">
                        Ekspor Laporan CSV
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
