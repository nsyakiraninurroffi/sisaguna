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
        $warnaSisa = $sisaMenit <= 0
            ? 'text-red-700'
            : ($sisaMenit < 30 ? 'text-amber-800' : 'text-brand-700');
    @endphp

    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('pic.donations.index') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-brand-700 hover:underline">
                &larr; Kembali ke Daftar Donasi
            </a>
        </div>

        <x-card padding="p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :status="$donation->status" />
                <x-status-badge :status="$donation->route" />
                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-3 py-0.5 text-xs font-medium text-gray-800">
                    {{ $jenisLabel }}
                </span>
            </div>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
                {{ $donation->menu_name }}
            </h1>

            <x-alert
                :type="$donation->route === 'distribusi' ? 'success' : 'warning'"
                :title="'Alasan Jalur (' . ($donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi') . ')'"
                class="mt-4"
            >
                {{ $alasanJalur }}
            </x-alert>

            @if ($donation->photo_path)
                <div class="mt-5 aspect-video w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-100">
                    <img
                        src="{{ asset('storage/' . $donation->photo_path) }}"
                        alt="Foto makanan {{ $donation->menu_name }}"
                        loading="lazy"
                        class="h-full w-full object-cover"
                    >
                </div>
            @endif

            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-100 pt-6 text-sm">
                <div>
                    <dt class="text-gray-600">Jumlah Porsi</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $donation->portions }} porsi</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Kondisi Makanan</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ ucfirst($donation->food_condition) }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Jenis Makanan</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $jenisLabel }}</dd>
                </div>
                @if ($itemType === 'kemasan' && $donation->expiry_date)
                    <div>
                        <dt class="text-gray-600">Tanggal Kedaluwarsa</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->expiry_date->format('d/m/Y') }}</dd>
                    </div>
                @elseif ($donation->cooked_at)
                    <div>
                        <dt class="text-gray-600">Jam Matang</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->cooked_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @else
                    <div>
                        <dt class="text-gray-600">Jam Disajikan</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->served_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-600">{{ $labelBatas }}</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $batasAmbil->format('d/m/Y H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Hitung Mundur Sisa Waktu</dt>
                    <dd
                        id="countdown-sisa"
                        data-deadline="{{ $batasAmbil->toIso8601String() }}"
                        class="mt-1 font-semibold js-countdown {{ $warnaSisa }}"
                    >
                        {{ $sisaMenit > 0 ? $sisaMenit . ' menit' : 'Waktu habis' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-600">Pernyataan Penyimpanan</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $donation->declaration_confirmed ? 'Sudah dikonfirmasi' : 'Tidak dicentang' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-600">Catatan</dt>
                    <dd class="mt-1 text-gray-900">{{ $donation->notes ?: '-' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card padding="p-6 sm:p-8">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                Riwayat Aktivitas
            </h2>

            @if ($donation->activityLogs->isEmpty())
                <p class="mt-3 text-sm text-gray-600">Belum ada catatan aktivitas.</p>
            @else
                <ul class="mt-4 divide-y divide-gray-100 text-sm">
                    @foreach ($donation->activityLogs as $log)
                        <li class="py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-gray-900">{{ $log->action }}</span>
                                <span class="text-xs text-gray-600">{{ $log->created_at->format('d/m/Y H:i') }} WIB</span>
                            </div>
                            <p class="mt-1 text-gray-700">{{ $log->description }}</p>
                            <p class="mt-0.5 text-xs text-gray-600">Oleh: {{ $log->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
