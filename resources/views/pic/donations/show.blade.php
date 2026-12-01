@extends('layouts.app')

@section('title', 'Detail Donasi')

@section('content')
    @php
        $statusStyles = [
            'tersedia' => ['label' => 'Tersedia', 'class' => 'bg-green-100 text-green-800 border-green-200'],
            'diklaim' => ['label' => 'Diklaim', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
            'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-800 border-red-200'],
            'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'class' => 'bg-gray-200 text-gray-700 border-gray-300'],
        ];

        $routeStyles = [
            'distribusi' => ['label' => 'Distribusi', 'class' => 'bg-green-50 text-green-700 border-green-200'],
            'daur_ulang' => ['label' => 'Daur Ulang', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
        ];

        $itemType = $donation->item_type ?? 'makanan_matang';
        $jenisLabel = $itemType === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
        $statusInfo = $statusStyles[$donation->status] ?? ['label' => $donation->status, 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
        $routeInfo = $routeStyles[$donation->route] ?? ['label' => $donation->route, 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
        $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
        $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
        $alasanJalur = $foodSafetyService->alasanJalur($donation->food_condition, $donation->safe_until, $itemType);
        $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Batas Aman (safe_until)';
    @endphp

    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a href="{{ route('pic.donations.index') }}" class="text-sm font-medium text-green-700 hover:underline">
                &larr; Kembali ke Daftar Donasi
            </a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $statusInfo['class'] }}">
                    {{ $statusInfo['label'] }}
                </span>
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $routeInfo['class'] }}">
                    Jalur: {{ $routeInfo['label'] }}
                </span>
                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-medium text-gray-700">
                    {{ $jenisLabel }}
                </span>
            </div>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
                {{ $donation->menu_name }}
            </h1>

            <div class="mt-4 rounded-lg border {{ $donation->route === 'distribusi' ? 'border-green-200 bg-green-50 text-green-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} p-4 text-sm">
                <p class="font-semibold">Alasan Jalur ({{ $routeInfo['label'] }})</p>
                <p class="mt-1">{{ $alasanJalur }}</p>
            </div>

            @if ($donation->photo_path)
                <div class="mt-5 overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                    <img
                        src="{{ asset('storage/' . $donation->photo_path) }}"
                        alt="Foto {{ $donation->menu_name }}"
                        class="max-h-80 w-full object-cover"
                    >
                </div>
            @endif

            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-100 pt-6 text-sm">
                <div>
                    <dt class="text-gray-500">Jumlah Porsi</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ $donation->portions }} porsi</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Kondisi Makanan</dt>
                    <dd class="mt-1 font-semibold text-gray-900">{{ ucfirst($donation->food_condition) }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Jenis Makanan</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $jenisLabel }}</dd>
                </div>
                @if ($itemType === 'kemasan' && $donation->expiry_date)
                    <div>
                        <dt class="text-gray-500">Tanggal Kedaluwarsa</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->expiry_date->format('d/m/Y') }}</dd>
                    </div>
                @elseif ($donation->cooked_at)
                    <div>
                        <dt class="text-gray-500">Jam Matang</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->cooked_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @else
                    <div>
                        <dt class="text-gray-500">Jam Disajikan</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $donation->served_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-500">{{ $labelBatas }}</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $batasAmbil->format('d/m/Y H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Hitung Mundur Sisa Waktu</dt>
                    <dd
                        id="countdown-sisa"
                        data-safe-until="{{ $batasAmbil->toIso8601String() }}"
                        class="mt-1 font-semibold {{ $sisaMenit > 0 ? 'text-green-700' : 'text-gray-600' }}"
                    >
                        @if ($sisaMenit > 0)
                            {{ $sisaMenit }} menit
                        @else
                            0 menit (melewati batas)
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Pernyataan Penyimpanan</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $donation->declaration_confirmed ? 'Sudah dikonfirmasi' : 'Tidak dicentang' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">Catatan</dt>
                    <dd class="mt-1 text-gray-900">{{ $donation->notes ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                Riwayat Aktivitas
            </h2>

            @if ($donation->activityLogs->isEmpty())
                <p class="mt-3 text-sm text-gray-500">Belum ada catatan aktivitas.</p>
            @else
                <ul class="mt-4 divide-y divide-gray-100 text-sm">
                    @foreach ($donation->activityLogs as $log)
                        <li class="py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-gray-900">{{ $log->action }}</span>
                                <span class="text-xs text-gray-500">{{ $log->created_at->format('d/m/Y H:i') }} WIB</span>
                            </div>
                            <p class="mt-1 text-gray-600">{{ $log->description }}</p>
                            <p class="mt-0.5 text-xs text-gray-500">Oleh: {{ $log->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('countdown-sisa');
            if (!el) return;

            const safeUntilMs = Date.parse(el.dataset.safeUntil);
            if (Number.isNaN(safeUntilMs)) return;

            function renderCountdown() {
                const diffSeconds = Math.floor((safeUntilMs - Date.now()) / 1000);
                if (diffSeconds <= 0) {
                    el.textContent = '0 menit (melewati batas aman)';
                    el.classList.remove('text-green-700');
                    el.classList.add('text-gray-600');
                    return false;
                }

                const hours = Math.floor(diffSeconds / 3600);
                const minutes = Math.floor((diffSeconds % 3600) / 60);
                const seconds = diffSeconds % 60;

                const parts = [];
                if (hours > 0) parts.push(hours + ' jam');
                parts.push(minutes + ' menit');
                parts.push(seconds + ' detik');

                el.textContent = parts.join(' ');
                return true;
            }

            if (renderCountdown()) {
                const timer = setInterval(function () {
                    if (!renderCountdown()) {
                        clearInterval(timer);
                    }
                }, 1000);
            }
        });
    </script>
@endsection
