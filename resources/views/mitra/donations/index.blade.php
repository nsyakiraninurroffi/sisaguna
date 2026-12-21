@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Donasi Tersedia')
@section('live', 'daftar')

@section('content')
    <x-page-header
        title="Donasi Tersedia"
        :subtitle="'Menampilkan donasi jalur ' . (auth()->user()->mitra_type === 'daur_ulang' ? 'daur ulang' : 'distribusi') . ' yang masih dalam batas pengambilan, diurutkan terdekat dari lokasi Anda.'"
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('mitra.claims.index')">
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
        {{-- Panel kontrol dan status pembaruan otomatis --}}
        <div class="mb-5 rounded-2xl border border-cream-200 bg-field p-4 shadow-2xs space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pb-3 border-b border-cream-200">
                <x-toggle
                    id="toggle-reachable-only"
                    name="reachable_only"
                    label="Hanya yang sempat dijangkau"
                    description="Saring kartu donasi di layar sesuai estimasi waktu tempuh."
                    :checked="false"
                />

                <x-toggle
                    id="toggle-auto-refresh"
                    name="auto_refresh"
                    label="Perbarui otomatis"
                    description="Daftar ikut berubah saat ada donasi baru atau diklaim, selama tab terbuka."
                    :checked="true"
                />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-brand-800">
                <div class="flex items-center gap-2">
                    <span id="mitra-poll-dot" class="h-2 w-2 rounded-full bg-solid" aria-hidden="true"></span>
                    <span id="mitra-poll-status" class="font-medium">Daftar diperbarui langsung saat ada perubahan.</span>
                </div>
                <span id="mitra-last-updated" class="font-semibold text-brand-900">
                    Terakhir diperbarui: {{ now()->format('H:i:s') }} WIB
                </span>
            </div>
        </div>

        <div id="mitra-donations-container">
            @include('mitra.donations._list', [
                'donations' => $donations,
                'foodSafetyService' => $foodSafetyService,
            ])
        </div>
    </div>
@endsection
