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
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-green-50 border border-green-200 px-3 py-1 text-xs font-semibold text-green-700">
                        Role: {{ $user->role }}
                    </span>

                    <h1 class="mt-3 text-xl sm:text-2xl font-bold text-gray-900">
                        Dashboard Dampak Food Rescue MBG
                    </h1>

                    <p class="mt-1 text-sm text-gray-600">
                        Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a
                        href="{{ route('admin.mitra.index') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
                    >
                        Verifikasi Mitra
                    </a>
                    <a
                        href="{{ route('admin.logs.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50"
                    >
                        Lihat Log Aktivitas
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-green-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-green-700">Porsi Tersalurkan</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($impact['total_porsi_tersalurkan']) }} porsi</p>
                <p class="mt-1 text-xs text-gray-600">
                    Estimasi {{ number_format($impact['estimasi_kg_tersalurkan'], 1) }} kg (selesai jalur distribusi)
                </p>
            </div>

            <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Porsi Didaur Ulang</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($impact['total_porsi_didaur_ulang']) }} porsi</p>
                <p class="mt-1 text-xs text-gray-600">
                    Estimasi {{ number_format($impact['estimasi_kg_didaur_ulang'], 1) }} kg (selesai jalur daur ulang)
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">Porsi Kedaluwarsa</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($impact['total_porsi_kedaluwarsa']) }} porsi</p>
                <p class="mt-1 text-xs text-gray-600">
                    Estimasi {{ number_format($impact['estimasi_kg_kedaluwarsa'], 1) }} kg
                </p>
            </div>

            <div class="rounded-xl border border-green-200 bg-green-50/60 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-green-800">Tingkat Penyelamatan</p>
                <p class="mt-2 text-2xl font-bold text-green-800">{{ number_format($impact['tingkat_penyelamatan'], 1) }}%</p>
                <p class="mt-1 text-xs text-gray-700">
                    {{ number_format($impact['total_porsi_selesai']) }} dari {{ number_format($impact['total_porsi']) }} porsi ({{ number_format($impact['total_donasi']) }} donasi)
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                        Tren Porsi 8 Minggu Terakhir
                    </h2>
                    <p class="text-xs text-gray-500">
                        Perbandingan porsi tersalurkan, didaur ulang, dan kedaluwarsa per minggu (asumsi {{ number_format($impact['berat_kg_per_porsi'], 1) }} kg/porsi).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-gray-700">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-green-600"></span>
                        Tersalurkan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-amber-500"></span>
                        Didaur Ulang
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-gray-400"></span>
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
                            <div class="w-full h-40 flex items-end justify-center gap-1 rounded-lg bg-gray-50 px-2 py-2 border border-gray-100" title="{{ $minggu['rentang'] }}">
                                <div class="w-3 rounded-t bg-green-600" style="height: {{ $hTersalurkan }}%;" title="Tersalurkan: {{ $minggu['tersalurkan'] }} porsi"></div>
                                <div class="w-3 rounded-t bg-amber-500" style="height: {{ $hDaurUlang }}%;" title="Didaur ulang: {{ $minggu['didaur_ulang'] }} porsi"></div>
                                <div class="w-3 rounded-t bg-gray-400" style="height: {{ $hKedaluwarsa }}%;" title="Kedaluwarsa: {{ $minggu['kedaluwarsa'] }} porsi"></div>
                            </div>
                            <p class="mt-2 text-xs font-semibold text-gray-700">{{ $minggu['label'] }}</p>
                            <p class="text-[11px] text-gray-500">
                                {{ $minggu['tersalurkan'] }}/{{ $minggu['didaur_ulang'] }}/{{ $minggu['kedaluwarsa'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                Ekspor Laporan CSV
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Unduh seluruh riwayat donasi beserta mitra dan jarak dalam format CSV (UTF-8 untuk Excel).
            </p>

            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('admin.reports.export') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700">
                        Tanggal Mulai
                    </label>
                    <input
                        id="start_date"
                        name="start_date"
                        type="date"
                        value="{{ old('start_date') }}"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >
                </div>

                <div>
                    <label for="end_date" class="block text-sm font-medium text-gray-700">
                        Tanggal Akhir
                    </label>
                    <input
                        id="end_date"
                        name="end_date"
                        type="date"
                        value="{{ old('end_date') }}"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >
                </div>

                <div>
                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 cursor-pointer"
                    >
                        Ekspor Laporan CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
