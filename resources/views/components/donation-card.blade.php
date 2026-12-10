@use('App\Support\Angka')

@props([
    'donation',
    'foodSafetyService',
    'mode' => 'pic',
    'distanceKm' => null,
])

@php
    $itemType = $donation->item_type ?? 'makanan_matang';
    $jenisLabel = $itemType === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
    $batasAmbil = $foodSafetyService->batasWaktuAmbil($donation);
    $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
    $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Batas aman';
    $waktuRelatif = $donation->created_at?->locale('id')->diffForHumans() ?? '-';

    $waktuMulai = match (true) {
        $donation->route === 'daur_ulang' => $donation->created_at ?? $batasAmbil->copy()->subHours((int) config('foodsafety.jendela_daur_ulang_jam', 24)),
        $itemType === 'kemasan' => $donation->created_at ?? $batasAmbil->copy()->subDay(),
        default => $donation->cooked_at ?? $donation->served_at ?? $batasAmbil->copy()->subMinutes((int) config('foodsafety.max_menit_sejak_matang', 240)),
    };

    $totalDetik = max(60, $waktuMulai->diffInSeconds($batasAmbil, false));
    $sisaDetik = max(0, now()->diffInSeconds($batasAmbil, false));
    $persenSisa = $sisaMenit <= 0 ? 0 : (int) max(4, min(100, round(($sisaDetik / $totalDetik) * 100)));

    $warnaTeksWaktu = $sisaMenit <= 0 || $sisaMenit < 30
        ? 'text-red-700'
        : ($sisaMenit < 90 ? 'text-amber-800' : 'text-brand-700');

    $warnaBarWaktu = $sisaMenit <= 0 || $sisaMenit < 30
        ? 'bg-red-600'
        : ($sisaMenit < 90 ? 'bg-amber-500' : 'bg-solid');

    $jarakTampil = $distanceKm ?? $donation->distance_km ?? null;
    $jarakUntukHitung = $jarakTampil !== null ? round((float) $jarakTampil, 2) : null;
    $estimasiTempuh = $donation->estimated_travel_minutes
        ?? ($jarakUntukHitung !== null ? $foodSafetyService->estimasiTempuhMenit($jarakUntukHitung) : null);
    $bisaDijangkau = $donation->is_reachable ?? $foodSafetyService->bisaDijangkau($donation, $jarakUntukHitung);
    $tampilkanIndikatorSisa = $donation->status === 'tersedia';
@endphp

<x-card
    as="article"
    hover
    padding="p-0"
    data-countdown-wrapper
    data-donation-card
    data-donation-id="{{ $donation->id }}"
    data-reachable="{{ $bisaDijangkau ? 'true' : 'false' }}"
    class="group relative flex flex-col overflow-hidden"
>
    @if ($donation->photo_path)
        <div class="sg-skeleton aspect-video w-full overflow-hidden rounded-none border-0 border-b border-cream-200">
            <img
                src="{{ route('donations.photo', $donation) }}"
                alt="Foto makanan {{ $donation->menu_name }}"
                loading="lazy"
                class="h-full w-full object-cover"
            >
        </div>
    @endif

    {{-- Isi Informasi Kartu --}}
    <div class="flex flex-1 flex-col p-5 space-y-4">
        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$donation->route" />
                    @if ($mode === 'pic')
                        <x-status-badge :status="$donation->status" />
                    @endif
                    <span class="inline-flex items-center rounded-full border border-cream-300 bg-cream-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-900">
                        {{ $jenisLabel }}
                    </span>
                </div>
                <span class="text-xs font-medium text-brand-800">{{ $waktuRelatif }}</span>
            </div>

            <h2 class="text-base sm:text-lg font-bold text-brand-900 leading-snug">
                {{ $donation->menu_name }}
            </h2>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-brand-800">
                <span class="font-bold text-brand-900">{{ Angka::format($donation->portions) }} porsi</span>
                <span aria-hidden="true">·</span>
                @if ($mode === 'mitra')
                    <span class="truncate font-medium">{{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                @else
                    <span>Kondisi: {{ ucfirst($donation->food_condition) }}</span>
                @endif
                @if ($jarakTampil !== null)
                    <span aria-hidden="true">·</span>
                    <span class="font-bold text-brand-900">{{ Angka::format($jarakTampil, 2) }} km</span>
                @endif
            </div>
        </div>

        {{-- Indikator Sisa Waktu (hijau, kuning, merah) khusus status tersedia --}}
        @if ($tampilkanIndikatorSisa)
            <div class="space-y-1.5 rounded-xl bg-cream-50 border border-cream-200 p-3">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-brand-800">{{ $labelBatas }}</span>
                    <span
                        class="font-bold js-countdown {{ $warnaTeksWaktu }}"
                        data-deadline="{{ $batasAmbil->toIso8601String() }}"
                        data-start="{{ $waktuMulai->toIso8601String() }}"
                    >
                        {{ $sisaMenit > 0 ? Angka::format($sisaMenit) . ' menit' : 'Waktu habis' }}
                    </span>
                </div>

                <div class="h-2 w-full overflow-hidden rounded-full bg-cream-200">
                    <div
                        role="progressbar"
                        aria-label="Sisa waktu pengambilan {{ $donation->menu_name }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $persenSisa }}"
                        class="h-full rounded-full js-progress-bar {{ $warnaBarWaktu }}"
                        style="width: {{ $persenSisa }}%;"
                    ></div>
                </div>

                <p class="text-[11px] font-medium text-brand-800">
                    Hingga {{ $batasAmbil->format('d/m/Y H:i') }} WIB
                </p>

                @if ($mode === 'mitra' && $estimasiTempuh !== null)
                    <p class="pt-1 border-t border-cream-200/80 text-xs font-medium text-brand-800">
                        Estimasi tempuh: <span class="font-bold text-brand-900">&plusmn;@angka($estimasiTempuh) menit</span>
                    </p>
                @endif
            </div>

            @if ($mode === 'mitra' && ! $bisaDijangkau)
                <div role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs text-amber-900">
                    <p class="font-bold">Mungkin tidak sempat</p>
                    <p class="mt-0.5 text-[11px] leading-relaxed">
                        Estimasi perjalanan (&plusmn;@angka($estimasiTempuh ?? 0) menit) melebihi sisa waktu pengambilan ({{ Angka::format($sisaMenit) }} menit).
                    </p>
                </div>
            @endif
        @else
            <div class="rounded-xl bg-cream-50 border border-cream-200 px-3 py-2.5 text-xs font-medium text-brand-800">
                <span>{{ $labelBatas }}: {{ $batasAmbil->format('d/m/Y H:i') }} WIB</span>
            </div>
        @endif

        {{-- Aksi Kartu --}}
        <div class="mt-auto pt-1">
            @if ($mode === 'pic')
                <a
                    href="{{ route('pic.donations.show', $donation) }}"
                    class="sg-transition inline-flex items-center justify-between w-full min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-field px-4 py-2.5 text-sm font-semibold text-brand-900 group-hover:bg-brand-50 group-hover:border-brand-300 after:absolute after:inset-0"
                >
                    <span>Lihat Detail</span>
                    <svg class="h-4 w-4 shrink-0 " viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </a>
            @elseif ($bisaDijangkau)
                <form method="POST" action="{{ route('mitra.donations.claim', $donation) }}">
                    @csrf
                    <x-button variant="primary" type="submit" class="w-full" loading-text="Memproses...">
                        Klaim Donasi
                    </x-button>
                </form>
            @else
                <div class="space-y-1.5">
                    <x-button variant="secondary" type="button" disabled aria-disabled="true" class="w-full">
                        Klaim Donasi
                    </x-button>
                    <p class="text-[11px] text-center font-medium text-brand-800">
                        Tombol dinonaktifkan karena waktu tempuh melebihi sisa batas pengambilan.
                    </p>
                </div>
            @endif
        </div>
    </div>
</x-card>
