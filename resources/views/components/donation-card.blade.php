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
        : ($sisaMenit < 90 ? 'bg-amber-500' : 'bg-brand-600');

    $jarakTampil = $distanceKm ?? $donation->distance_km ?? null;
    $jarakUntukHitung = $jarakTampil !== null ? round((float) $jarakTampil, 2) : null;
    $estimasiTempuh = $donation->estimated_travel_minutes
        ?? ($jarakUntukHitung !== null ? $foodSafetyService->estimasiTempuhMenit($jarakUntukHitung) : null);
    $bisaDijangkau = $donation->is_reachable ?? $foodSafetyService->bisaDijangkau($donation, $jarakUntukHitung);
    $tampilkanIndikatorSisa = $donation->status === 'tersedia';
@endphp

<article
    data-countdown-wrapper
    class="group relative sg-transition flex flex-col overflow-hidden rounded-[var(--radius-card)] border border-cream-200 bg-white shadow-[var(--shadow-card)] hover:shadow-[var(--shadow-elevated)] hover:border-brand-300"
>
    {{-- Media Foto Donasi / Ilustrasi Placeholder Hangat --}}
    <div class="relative aspect-video w-full overflow-hidden bg-cream-100 border-b border-cream-200">
        @if ($donation->photo_path)
            <img
                src="{{ route('donations.photo', $donation) }}"
                alt="Foto makanan {{ $donation->menu_name }}"
                loading="lazy"
                class="sg-transition h-full w-full object-cover group-hover:scale-[1.02]"
            >
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br {{ $donation->route === 'daur_ulang' ? 'from-accent-50 via-cream-100 to-cream-50' : 'from-brand-50 via-cream-100 to-cream-50' }}" aria-hidden="true">
                @if ($itemType === 'kemasan')
                    <svg class="h-14 w-14 text-accent-600/80" viewBox="0 0 64 64" fill="none">
                        <rect x="18" y="16" width="28" height="36" rx="6" fill="#ffffff" stroke="currentColor" stroke-width="2.5" />
                        <path d="M18 24 24 12h16l6 12" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M26 36h12" stroke="#165b3c" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                @else
                    <svg class="h-14 w-14 text-brand-700/80" viewBox="0 0 64 64" fill="none">
                        <path d="M14 34h36a18 18 0 0 1-36 0Z" fill="#ffffff" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M10 34h44" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M24 25c0-3 2-5 2-8M32 25c0-3 2-5 2-8M40 25c0-3 2-5 2-8" stroke="#ea6c1e" stroke-width="2.4" stroke-linecap="round" />
                    </svg>
                @endif
            </div>
        @endif

        <span class="absolute top-3 left-3 inline-flex items-center rounded-full border border-white/80 bg-white/95 backdrop-blur px-2.5 py-0.5 text-[11px] font-semibold text-gray-800 shadow-2xs">
            {{ $jenisLabel }}
        </span>

        @if ($jarakTampil !== null)
            <span class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-full bg-brand-900/90 px-2.5 py-0.5 text-[11px] font-bold text-white shadow-2xs">
                <svg class="h-3 w-3 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.842 11.842 0 0 0 .976.544l.062.029.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ Angka::format($jarakTampil, 2) }} km</span>
            </span>
        @endif
    </div>

    {{-- Isi Informasi Kartu --}}
    <div class="flex flex-1 flex-col p-5 space-y-4">
        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$donation->route" />
                    @if ($mode === 'pic')
                        <x-status-badge :status="$donation->status" />
                    @endif
                </div>
                <span class="text-xs text-gray-600">{{ $waktuRelatif }}</span>
            </div>

            <h2 class="text-base sm:text-lg font-bold text-gray-900 leading-snug">
                {{ $donation->menu_name }}
            </h2>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-gray-600">
                <span class="font-bold text-gray-900">{{ Angka::format($donation->portions) }} porsi</span>
                <span aria-hidden="true">·</span>
                @if ($mode === 'mitra')
                    <span class="truncate">{{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                @else
                    <span>Kondisi: {{ ucfirst($donation->food_condition) }}</span>
                @endif
            </div>
        </div>

        {{-- Indikator Sisa Waktu (hijau, kuning, merah) khusus status tersedia --}}
        @if ($tampilkanIndikatorSisa)
            <div class="space-y-1.5 rounded-xl bg-cream-50 border border-cream-200 p-3">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="font-medium text-gray-600">{{ $labelBatas }}</span>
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
                        class="sg-transition h-full rounded-full js-progress-bar {{ $warnaBarWaktu }}"
                        style="width: {{ $persenSisa }}%;"
                    ></div>
                </div>

                <p class="text-[11px] text-gray-600">
                    Hingga {{ $batasAmbil->format('d/m/Y H:i') }} WIB
                </p>

                @if ($mode === 'mitra' && $estimasiTempuh !== null)
                    <p class="pt-1 border-t border-cream-200/80 text-xs font-medium text-gray-700">
                        Estimasi tempuh: <span class="font-bold text-gray-900">&plusmn;@angka($estimasiTempuh) menit</span>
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
            <div class="rounded-xl bg-cream-50/70 border border-cream-200 px-3 py-2.5 text-xs text-gray-600">
                <span>{{ $labelBatas }}: {{ $batasAmbil->format('d/m/Y H:i') }} WIB</span>
            </div>
        @endif

        {{-- Aksi Kartu --}}
        <div class="mt-auto pt-1">
            @if ($mode === 'pic')
                <a
                    href="{{ route('pic.donations.show', $donation) }}"
                    class="sg-transition inline-flex items-center justify-between w-full min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-white px-4 py-2.5 text-sm font-semibold text-brand-800 group-hover:bg-brand-50 group-hover:border-brand-300 after:absolute after:inset-0"
                >
                    <span>Lihat Detail</span>
                    <svg class="h-4 w-4 shrink-0 sg-transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
                    <button
                        type="button"
                        disabled
                        aria-disabled="true"
                        class="inline-flex items-center justify-center gap-2 min-h-[44px] w-full rounded-[var(--radius-control)] border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-500 cursor-not-allowed"
                    >
                        Klaim Donasi
                    </button>
                    <p class="text-[11px] text-center text-gray-600">
                        Tombol dinonaktifkan karena waktu tempuh melebihi sisa batas pengambilan.
                    </p>
                </div>
            @endif
        </div>
    </div>
</article>
