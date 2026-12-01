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
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-cream-200 bg-white px-4 py-2.5 text-xs text-gray-600 shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                <span id="mitra-poll-status">Daftar diperbarui otomatis tiap 30 detik.</span>
            </div>
            <span id="mitra-last-updated" class="font-medium text-gray-700">
                Terakhir diperbarui: {{ now()->format('H:i:s') }} WIB
            </span>
        </div>

        <div id="mitra-donations-container">
            @include('mitra.donations._list', [
                'donations' => $donations,
                'foodSafetyService' => $foodSafetyService,
            ])
        </div>
    </div>
@endsection
