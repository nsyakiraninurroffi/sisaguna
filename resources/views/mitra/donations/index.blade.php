@extends('layouts.app')

@section('title', 'Donasi Tersedia')

@section('content')
    <x-page-header
        title="Donasi Tersedia"
        :subtitle="'Menampilkan donasi jalur ' . (auth()->user()->mitra_type === 'daur_ulang' ? 'daur ulang' : 'distribusi') . ' yang masih dalam batas pengambilan, diurutkan terdekat dari lokasi Anda.'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('mitra.dashboard')],
            ['label' => 'Donasi Tersedia'],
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

    @if ($donations->isEmpty())
        <x-empty-state
            title="Belum ada donasi tersedia saat ini"
            description="Saat ini belum ada donasi aktif yang sesuai dengan tipe kemitraan Anda. Silakan periksa kembali secara berkala atau cek riwayat klaim Anda."
        >
            <x-button variant="primary" :href="route('mitra.claims.index')">
                Lihat Riwayat Klaim
            </x-button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($donations as $donation)
                <x-donation-card
                    :donation="$donation"
                    :food-safety-service="$foodSafetyService"
                    mode="mitra"
                />
            @endforeach
        </div>

        @if ($donations->hasPages())
            <div class="mt-6">
                {{ $donations->links() }}
            </div>
        @endif
    @endif
@endsection
