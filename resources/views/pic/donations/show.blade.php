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
                <x-button variant="secondary" :href="route('pic.donations.index')">
                    &larr; Kembali
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <x-card padding="p-5 sm:p-8" data-countdown-wrapper>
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
                        class="sg-transition h-full rounded-full js-progress-bar {{ $warnaBarWaktu }}"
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
