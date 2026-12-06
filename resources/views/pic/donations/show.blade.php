@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Detail Donasi')

@section('content')
    @php
        $itemType = $donation->item_type ?? 'makanan_matang';
        $jenisLabel = $itemType === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
        $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
        $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
        $alasanJalur = $foodSafetyService->alasanJalur($donation->food_condition, $donation->safe_until, $itemType);
        $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Batas Aman (safe_until)';

        $waktuMulai = match (true) {
            $donation->route === 'daur_ulang' => $donation->created_at ?? $batasAmbil->copy()->subHours((int) config('foodsafety.jendela_daur_ulang_jam', 24)),
            $itemType === 'kemasan' => $donation->created_at ?? $batasAmbil->copy()->subDay(),
            default => $donation->cooked_at ?? $donation->served_at ?? $batasAmbil->copy()->subMinutes((int) config('foodsafety.max_menit_sejak_matang', 240)),
        };

        $totalDetik = max(60, $waktuMulai->diffInSeconds($batasAmbil, false));
        $sisaDetik = max(0, now()->diffInSeconds($batasAmbil, false));
        $persenSisa = $sisaMenit <= 0 ? 0 : (int) max(4, min(100, round(($sisaDetik / $totalDetik) * 100)));

        $warnaSisa = $sisaMenit <= 0 || $sisaMenit < 30
            ? 'text-red-700'
            : ($sisaMenit < 90 ? 'text-amber-800' : 'text-brand-700');

        $warnaBarWaktu = $sisaMenit <= 0 || $sisaMenit < 30
            ? 'bg-red-600'
            : ($sisaMenit < 90 ? 'bg-amber-500' : 'bg-brand-600');
    @endphp

    <div class="mx-auto w-full max-w-3xl space-y-6">
        <x-page-header
            :title="$donation->menu_name"
            :subtitle="'Dicatat ' . ($donation->created_at?->locale('id')->diffForHumans() ?? '-') . ' · Rincian keamanan pangan, status penyaluran, dan riwayat aktivitas.'"
            :breadcrumbs="[
                ['label' => 'Dashboard', 'url' => route('pic.dashboard')],
                ['label' => 'Daftar Donasi', 'url' => route('pic.donations.index')],
            ]"
        >
            <x-slot:actions>
                <x-button variant="glass" :href="route('pic.donations.index')">
                    &larr; Kembali
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <x-card padding="p-5 sm:p-8" data-countdown-wrapper style="view-transition-name: donation-card-{{ $donation->id }};">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :status="$donation->status" />
                <x-status-badge :status="$donation->route" />
                <span class="inline-flex items-center rounded-full border border-cream-300 bg-cream-100 px-3 py-0.5 text-xs font-semibold text-gray-800">
                    {{ $jenisLabel }}
                </span>
            </div>

            <x-alert
                :type="$donation->route === 'distribusi' ? 'success' : 'warning'"
                :title="'Alasan Jalur (' . ($donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi') . ')'"
                class="mt-4"
            >
                {{ $alasanJalur }}
            </x-alert>

            @if ($donation->photo_path)
                <div class="mt-5 aspect-video w-full overflow-hidden rounded-2xl border border-cream-200 bg-cream-100">
                    <img
                        src="{{ route('donations.photo', $donation) }}"
                        alt="Foto makanan {{ $donation->menu_name }}"
                        loading="lazy"
                        class="h-full w-full object-cover"
                    >
                </div>
            @endif

            {{-- Indikator Hitung Mundur Progresif --}}
            <div class="mt-5 rounded-2xl border border-cream-200 bg-cream-50 p-4 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="font-semibold text-gray-700">Hitung Mundur Sisa Waktu</span>
                    <span
                        id="countdown-sisa"
                        data-deadline="{{ $batasAmbil->toIso8601String() }}"
                        data-start="{{ $waktuMulai->toIso8601String() }}"
                        class="font-bold js-countdown {{ $warnaSisa }}"
                    >
                        {{ $sisaMenit > 0 ? Angka::format($sisaMenit) . ' menit' : 'Waktu habis' }}
                    </span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-cream-200">
                    <div
                        role="progressbar"
                        aria-label="Indikator sisa waktu pengambilan"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $persenSisa }}"
                        class="sg-progress-bar h-full rounded-full js-progress-bar {{ $warnaBarWaktu }} {{ $sisaMenit > 0 && $sisaMenit < 30 ? 'sg-pulse-urgent' : '' }}"
                        style="width: {{ $persenSisa }}%;"
                    ></div>
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-cream-200 pt-6 text-sm">
                <div>
                    <dt class="text-gray-600">Jumlah Porsi</dt>
                    <dd class="mt-1 font-bold text-gray-900">@angka($donation->portions) porsi</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Kondisi Makanan</dt>
                    <dd class="mt-1 font-bold text-gray-900">{{ ucfirst($donation->food_condition) }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Jenis Makanan</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $jenisLabel }}</dd>
                </div>
                @if ($itemType === 'kemasan' && $donation->expiry_date)
                    <div>
                        <dt class="text-gray-600">Tanggal Kedaluwarsa</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $donation->expiry_date->format('d/m/Y') }}</dd>
                    </div>
                @elseif ($donation->cooked_at)
                    <div>
                        <dt class="text-gray-600">Jam Matang</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $donation->cooked_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @else
                    <div>
                        <dt class="text-gray-600">Jam Disajikan</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $donation->served_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-600">{{ $labelBatas }}</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $batasAmbil->format('d/m/Y H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Pernyataan Penyimpanan</dt>
                    <dd class="mt-1 font-semibold text-gray-900">
                        {{ $donation->declaration_confirmed ? 'Sudah dikonfirmasi' : 'Tidak dicentang' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-600">Catatan</dt>
                    <dd class="mt-1 text-gray-900">{{ $donation->notes ?: '-' }}</dd>
                </div>
            </dl>
        </x-card>

        @if ($donation->status === 'tersedia' && ! $foodSafetyService->sudahLewatBatasAmbil($donation))
            <x-card padding="p-5 sm:p-8" class="border-brand-200 bg-brand-50/35">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-gray-900">
                            Kabari Mitra Terdekat via WhatsApp
                        </h2>
                        <p class="mt-1 text-xs sm:text-sm text-gray-600">
                            Menampilkan maksimal 3 mitra {{ $donation->route === 'daur_ulang' ? 'daur ulang' : 'distribusi' }} terverifikasi terdekat yang masih sempat menjangkau batas pengambilan.
                        </p>
                    </div>
                    <x-status-badge :status="$donation->route" />
                </div>

                @if ($nearestMitras->isEmpty())
                    <p class="mt-4 rounded-xl border border-cream-200 bg-white px-4 py-3 text-sm text-gray-600">
                        Belum ada mitra terverifikasi bernomor WhatsApp yang sesuai jalur dan masih sempat menjangkau donasi ini.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-cream-200 rounded-2xl border border-cream-200 bg-white">
                        @foreach ($nearestMitras as $item)
                            @php
                                $mitraUser = $item['mitra'];
                            @endphp
                            <li class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="font-bold text-gray-900 truncate">
                                        {{ $mitraUser->organization_name ?: $mitraUser->name }}
                                    </p>
                                    <p class="text-xs text-gray-600">
                                        @if ($item['distance_km'] !== null)
                                            Jarak @angka($item['distance_km'], 2) km
                                            @if ($item['estimated_travel_minutes'] !== null)
                                                &middot; Estimasi tempuh &plusmn;@angka($item['estimated_travel_minutes']) menit
                                            @endif
                                        @else
                                            Koordinat lokasi belum lengkap
                                        @endif
                                    </p>
                                </div>

                                <a
                                    href="{{ $item['whatsapp_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="sg-transition inline-flex items-center justify-center gap-2 min-h-[44px] shrink-0 rounded-[var(--radius-control)] bg-brand-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-2xs hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-700/30"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 2c-4.418 0-8 3.313-8 7.4 0 1.622.567 3.122 1.528 4.34L2.5 17.5l3.927-.986A8.31 8.31 0 0 0 10 16.8c4.418 0 8-3.313 8-7.4S14.418 2 10 2Zm-2.5 6.4a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8Zm2.5 0a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8Zm2.5 0a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8Z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Kabari via WhatsApp</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endif

        <x-card padding="p-5 sm:p-8">
            <h2 class="text-base sm:text-lg font-bold text-gray-900">
                Riwayat Aktivitas
            </h2>

            @if ($donation->activityLogs->isEmpty())
                <p class="mt-3 text-sm text-gray-600">Belum ada catatan aktivitas.</p>
            @else
                <ul class="mt-4 divide-y divide-cream-200 text-sm">
                    @foreach ($donation->activityLogs as $log)
                        <li class="py-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-full bg-cream-100 border border-cream-300 px-2.5 py-0.5 text-xs font-semibold text-gray-800">
                                    {{ $log->action }}
                                </span>
                                <span class="text-xs text-gray-600">{{ $log->created_at->format('d/m/Y H:i') }} WIB</span>
                            </div>
                            <p class="mt-1.5 text-gray-800">{{ $log->description }}</p>
                            <p class="mt-0.5 text-xs text-gray-600">Oleh: {{ $log->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
