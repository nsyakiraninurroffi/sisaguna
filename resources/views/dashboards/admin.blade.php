@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('live', 'halaman')

@section('content')
    @php
        $trenMingguan = $impact['tren_mingguan'] ?? [];
        $maxPorsi = 1;
        foreach ($trenMingguan as $minggu) {
            $maxPorsi = max($maxPorsi, (int) $minggu['tersalurkan'], (int) $minggu['didaur_ulang'], (int) $minggu['kedaluwarsa']);
        }
        $midPorsi = (int) round($maxPorsi / 2);

        $totalPorsi = max(1, (int) ($impact['total_porsi'] ?? 0));
        $pctDistribusi = $impact['total_porsi'] > 0 ? round(($impact['total_porsi_tersalurkan'] / $totalPorsi) * 100, 1) : 0.0;
        $pctDaurUlang = $impact['total_porsi'] > 0 ? round(($impact['total_porsi_didaur_ulang'] / $totalPorsi) * 100, 1) : 0.0;
        $pctKedaluwarsa = $impact['total_porsi'] > 0 ? round(($impact['total_porsi_kedaluwarsa'] / $totalPorsi) * 100, 1) : 0.0;
    @endphp

    <div class="space-y-6">
        <x-page-header
            :title="'Dashboard Dampak ' . config('app.name', 'SisaGuna')"
            :subtitle="'Selamat datang, ' . $user->name . ' · ' . $user->role_label . '. Pantau dampak penyelamatan pangan dan verifikasi mitra.'"
        >
            <x-slot:actions>
                <x-button variant="primary" :href="route('admin.mitra.index')">
                    Verifikasi Mitra
                </x-button>
                <x-button variant="secondary" :href="route('admin.logs.index')">
                    Lihat Log Aktivitas
                </x-button>
                @if (filled(config('asisten.gemini.api_key')))
                    <x-button variant="secondary" type="button" data-asisten-ringkasan :data-url="route('admin.asisten.ringkasan')">
                    <x-ompi class="h-5 w-5 shrink-0" />
                    <span>Ringkasan dari {{ config('asisten.nama') }}</span>
                </x-button>
                @endif
            </x-slot:actions>
        </x-page-header>

        @if ($impact['ada_data_contoh'] ?? false)
            <x-alert type="info">
                <strong>Data contoh:</strong> sebagian angka dan tren berasal dari riwayat 8 minggu buatan seeder untuk demo, digabung dengan donasi yang dicatat langsung.
            </x-alert>
        @endif

        {{-- Ringkasan dampak dari asisten: diisi lewat asisten.js setelah tombol "Ringkasan AI" ditekan --}}
        @if (filled(config('asisten.gemini.api_key')))
        <x-card hidden data-asisten-ringkasan-hasil padding="p-5 sm:p-6" class="border-brand-200">
            <div class="flex items-start gap-3">
                <span class="sg-ompi-lencana inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-100" aria-hidden="true">
                    <x-ompi class="h-7 w-7" />
                </span>
                <div class="min-w-0 flex-1" role="status" aria-live="polite">
                    <h2 class="text-base font-bold text-gray-900">Ringkasan dampak dari {{ config('asisten.nama') }}</h2>
                    <div class="mt-1 space-y-2 text-sm leading-relaxed text-gray-900" data-asisten-ringkasan-isi></div>
                    <p class="mt-2 text-xs font-semibold text-brand-800">Ditulis oleh Gemini dari angka dashboard</p>
                </div>
            </div>
        </x-card>
        @endif

        {{-- Panel Perlu Tindakan: Mitra Belum Terverifikasi --}}
        @if ($unverifiedMitras->isNotEmpty())
            <x-card padding="p-5 sm:p-6" class="border-accent-200 bg-accent-50/45">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent-100 text-accent-800" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-gray-900">
                                Perlu Tindakan: @angka($unverifiedMitras->count()) Mitra Menunggu Verifikasi
                            </h2>
                            <p class="text-xs text-gray-700">
                                Mitra belum terverifikasi tidak dapat mengklaim donasi sebelum disetujui admin.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('admin.mitra.index') }}" class="inline-flex min-h-[44px] items-center text-xs font-bold text-accent-800 hover:underline shrink-0">
                        Kelola Semua Mitra &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($unverifiedMitras->take(4) as $mitraPending)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-cream-200 bg-field p-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-gray-900">
                                    {{ $mitraPending->organization_name ?: $mitraPending->name }}
                                </p>
                                <p class="truncate text-xs text-gray-600">
                                    {{ $mitraPending->name }} · {{ $mitraPending->role_label }}
                                </p>
                            </div>

                            <form method="POST" action="{{ route('admin.mitra.verify', $mitraPending) }}" class="shrink-0">
                                @csrf
                                <x-button variant="primary" size="sm" type="submit" class="w-full sm:w-auto" loading-text="Memproses...">
                                    Verifikasi
                                </x-button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

        {{-- Tingkat penyelamatan: indikator air cair, sentuh untuk memberi riak --}}
        <x-card padding="p-5 sm:p-6">
            <div class="flex flex-col items-center gap-5 sm:flex-row sm:gap-8">
                <div class="sg-gauge shrink-0" data-gauge data-live-keep="gauge" data-value="{{ $impact['tingkat_penyelamatan'] }}" role="img" aria-label="Tingkat penyelamatan {{ Angka::format($impact['tingkat_penyelamatan'], 1) }} persen">
                    <canvas aria-hidden="true"></canvas>
                    <span class="sg-gauge-value" data-countup data-live-text>{{ Angka::format($impact['tingkat_penyelamatan'], 1) }}%</span>
                </div>
                <div class="min-w-0 text-center sm:text-left">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-900">Tingkat Penyelamatan</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-brand-800">
                        {{ Angka::format($impact['total_porsi_selesai']) }} dari {{ Angka::format($impact['total_porsi']) }} porsi tersalurkan atau didaur ulang ({{ Angka::format($impact['total_donasi']) }} donasi).
                    </p>
                    <p class="mt-2 text-xs text-gray-700">Sentuh atau geser airnya. Di ponsel, miringkan perangkat.</p>
                </div>
            </div>
        </x-card>

        {{-- Kartu Angka Dampak dengan Ikon & Perbandingan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card
                label="Porsi Tersalurkan"
                :value="Angka::format($impact['total_porsi_tersalurkan']) . ' porsi'"
                :subtitle="'Estimasi ' . Angka::format($impact['estimasi_kg_tersalurkan'], 1) . ' kg · ' . Angka::format($pctDistribusi, 1) . '% dari total'"
                tone="green"
                icon="check"
            />

            <x-stat-card
                label="Porsi Didaur Ulang"
                :value="Angka::format($impact['total_porsi_didaur_ulang']) . ' porsi'"
                :subtitle="'Estimasi ' . Angka::format($impact['estimasi_kg_didaur_ulang'], 1) . ' kg · ' . Angka::format($pctDaurUlang, 1) . '% dari total'"
                tone="amber"
                icon="recycle"
            />

            <x-stat-card
                label="Porsi Kedaluwarsa"
                :value="Angka::format($impact['total_porsi_kedaluwarsa']) . ' porsi'"
                :subtitle="'Estimasi ' . Angka::format($impact['estimasi_kg_kedaluwarsa'], 1) . ' kg · ' . Angka::format($pctKedaluwarsa, 1) . '% dari total'"
                tone="neutral"
                icon="clock"
            />

        </div>

        {{-- Grafik Batang Mingguan dengan Sumbu, Legenda, dan Tooltip --}}
        <x-card padding="p-5 sm:p-6" data-chart>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900">
                        Tren Porsi 8 Minggu Terakhir
                    </h2>
                    <p class="text-xs text-gray-600 mt-0.5">
                        Perbandingan porsi tersalurkan, didaur ulang, dan kedaluwarsa per minggu (asumsi @angka($impact['berat_kg_per_porsi'], 1) kg/porsi).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-gray-800">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-solid" aria-hidden="true"></span>
                        Tersalurkan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-accent-500" aria-hidden="true"></span>
                        Didaur Ulang
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-stone-400" aria-hidden="true"></span>
                        Kedaluwarsa
                    </span>
                </div>
            </div>

            <p data-chart-readout aria-live="polite" class="mb-3 min-h-[2.5rem] rounded-xl glass-inset px-3 py-2 text-sm font-semibold text-brand-900"></p>

            <div class="overflow-x-auto pb-1">
                <div class="min-w-[560px] flex gap-3 pt-2 border-t border-cream-200">
                    {{-- Sumbu Y --}}
                    <div class="flex flex-col justify-between h-44 py-2 text-[11px] font-medium text-gray-500 text-right w-10 shrink-0" aria-hidden="true">
                        <span>@angka($maxPorsi)</span>
                        <span>@angka($midPorsi)</span>
                        <span>0</span>
                    </div>

                    {{-- Kolom 8 Minggu --}}
                    <div class="flex-1 grid grid-cols-8 gap-2.5">
                        @foreach ($trenMingguan as $minggu)
                            @php
                                $hTersalurkan = $minggu['tersalurkan'] > 0 ? max(8, (int) round(($minggu['tersalurkan'] / $maxPorsi) * 100)) : 0;
                                $hDaurUlang = $minggu['didaur_ulang'] > 0 ? max(8, (int) round(($minggu['didaur_ulang'] / $maxPorsi) * 100)) : 0;
                                $hKedaluwarsa = $minggu['kedaluwarsa'] > 0 ? max(8, (int) round(($minggu['kedaluwarsa'] / $maxPorsi) * 100)) : 0;
                            @endphp

                            <div class="flex flex-col items-center">
                                <button
                                    type="button"
                                    data-week
                                    data-range="{{ $minggu['rentang'] }}"
                                    data-a="{{ $minggu['tersalurkan'] }}"
                                    data-b="{{ $minggu['didaur_ulang'] }}"
                                    data-c="{{ $minggu['kedaluwarsa'] }}"
                                    aria-pressed="false"
                                    class="sg-week relative w-full h-44 flex items-end justify-center gap-1 rounded-xl bg-cream-50 px-1.5 py-2 border border-cream-200 cursor-pointer"
                                    title="Minggu {{ $minggu['rentang'] }}: {{ Angka::format($minggu['tersalurkan']) }} tersalurkan, {{ Angka::format($minggu['didaur_ulang']) }} daur ulang, {{ Angka::format($minggu['kedaluwarsa']) }} kedaluwarsa"
                                >
                                    <span class="pointer-events-none absolute inset-x-2 top-1/2 border-t border-dashed border-cream-300/70" aria-hidden="true"></span>
                                    <div
                                        class="sg-bar relative z-10 w-3 rounded-t-md bg-solid"
                                        style="--bar-i: {{ $loop->index }}; height: {{ $hTersalurkan }}%;"
                                        title="Tersalurkan ({{ $minggu['rentang'] }}): {{ Angka::format($minggu['tersalurkan']) }} porsi"
                                        aria-label="Minggu {{ $minggu['label'] }} Tersalurkan {{ Angka::format($minggu['tersalurkan']) }} porsi"
                                    ></div>
                                    <div
                                        class="sg-bar relative z-10 w-3 rounded-t-md bg-accent-500"
                                        style="--bar-i: {{ $loop->index }}; height: {{ $hDaurUlang }}%;"
                                        title="Didaur ulang ({{ $minggu['rentang'] }}): {{ Angka::format($minggu['didaur_ulang']) }} porsi"
                                        aria-label="Minggu {{ $minggu['label'] }} Didaur ulang {{ Angka::format($minggu['didaur_ulang']) }} porsi"
                                    ></div>
                                    <div
                                        class="sg-bar relative z-10 w-3 rounded-t-md bg-stone-400"
                                        style="--bar-i: {{ $loop->index }}; height: {{ $hKedaluwarsa }}%;"
                                        title="Kedaluwarsa ({{ $minggu['rentang'] }}): {{ Angka::format($minggu['kedaluwarsa']) }} porsi"
                                        aria-label="Minggu {{ $minggu['label'] }} Kedaluwarsa {{ Angka::format($minggu['kedaluwarsa']) }} porsi"
                                    ></div>
                                </button>
                                <p class="mt-2 text-xs font-bold text-gray-800">{{ $minggu['label'] }}</p>
                                <p class="text-[11px] text-gray-600">
                                    @angka($minggu['tersalurkan'])/@angka($minggu['didaur_ulang'])/@angka($minggu['kedaluwarsa'])
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Ekspor Laporan CSV --}}
        <x-card padding="p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900">
                        Ekspor Laporan CSV
                    </h2>
                    <p class="mt-1 text-sm text-gray-600">
                        Unduh seluruh riwayat donasi beserta mitra dan jarak dalam format CSV (UTF-8 untuk Excel).
                    </p>
                </div>
                <span class="rounded-full bg-cream-100 border border-cream-300 px-3 py-1 text-xs font-semibold text-gray-700">
                    Total siap ekspor: @angka($impact['total_donasi']) donasi (@angka($impact['total_porsi']) porsi)
                </span>
            </div>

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
