@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Donasi Tersedia')

@section('content')
    <x-page-header
        title="Donasi Tersedia"
        :subtitle="'Menampilkan donasi jalur ' . (auth()->user()->mitra_type === 'daur_ulang' ? 'daur ulang' : 'distribusi') . ' yang masih dalam batas pengambilan, diurutkan terdekat dari lokasi Anda.'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('mitra.dashboard')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="glass" :href="route('mitra.claims.index')">
                Riwayat Klaim Saya
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" title="Permintaan klaim belum dapat diproses" class="mb-5">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div
        id="mitra-donations-live"
        data-feed-url="{{ route('mitra.donations.feed') }}"
        data-poll-interval="30000"
        data-current-page="{{ $donations->currentPage() }}"
    >
        {{-- Panel Kontrol & Status Pembaruan Otomatis (tanpa .glass agar toggle track tetap efisien) --}}
        <div class="mb-5 rounded-2xl border border-cream-200 bg-white/88 p-4 shadow-2xs space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pb-3 border-b border-cream-200">
                <x-glass-toggle
                    id="toggle-reachable-only"
                    name="reachable_only"
                    label="Hanya yang sempat dijangkau"
                    description="Saring kartu donasi di layar sesuai estimasi waktu tempuh."
                    :checked="false"
                />

                <x-glass-toggle
                    id="toggle-auto-refresh"
                    name="auto_refresh"
                    label="Perbarui otomatis"
                    description="Muat ulang daftar setiap 30 detik selama tab terbuka."
                    :checked="true"
                />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-brand-800">
                <div class="flex items-center gap-2">
                    <span id="mitra-poll-dot" class="h-2 w-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                    <span id="mitra-poll-status" class="font-medium">Daftar diperbarui otomatis tiap 30 detik.</span>
                </div>
                <span id="mitra-last-updated" class="font-semibold text-brand-900">
                    Terakhir diperbarui: {{ now()->format('H:i:s') }} WIB
                </span>
            </div>
        </div>

        {{-- Kerangka muat (hanya tampil oleh JS bila fetch melebihi 150ms, gradient digeser lewat transform) --}}
        <div id="mitra-poll-skeleton" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" aria-hidden="true">
            @for ($s = 0; $s < 3; $s++)
                <div class="rounded-[var(--radius-card)] border border-cream-200 bg-white/85 overflow-hidden p-5 space-y-4">
                    <div class="h-36 rounded-xl sg-skeleton"></div>
                    <div class="h-5 w-2/3 rounded-lg sg-skeleton"></div>
                    <div class="h-4 w-1/2 rounded-lg sg-skeleton"></div>
                    <div class="h-11 rounded-full sg-skeleton"></div>
                </div>
            @endfor
        </div>

        <div id="mitra-donations-container">
            @include('mitra.donations._list', [
                'donations' => $donations,
                'foodSafetyService' => $foodSafetyService,
            ])
        </div>
    </div>
@endsection
