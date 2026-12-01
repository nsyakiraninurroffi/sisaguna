@extends('layouts.app')

@section('title', 'Dashboard Mitra')

@section('content')
    <div class="space-y-6">
        <x-card padding="p-6 sm:p-8">
            <span class="inline-flex items-center rounded-full bg-brand-50 border border-brand-200 px-3 py-1 text-xs font-semibold text-brand-800">
                Role: {{ $user->role }}
            </span>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
                Dashboard Mitra
            </h1>

            <p class="mt-2 text-sm sm:text-base text-gray-600">
                Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
            </p>

            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-gray-100 pt-6 text-sm">
                <div>
                    <dt class="text-gray-600">Nama Pengguna</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Role</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->role }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Tipe Mitra</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->mitra_type ?? '-' }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-6">
                <x-button variant="primary" :href="route('mitra.donations.index')">
                    Lihat Donasi Tersedia
                </x-button>
                <x-button variant="secondary" :href="route('mitra.claims.index')">
                    Riwayat Klaim
                </x-button>
            </div>
        </x-card>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card label="Klaim Selesai" :value="$summary['selesai'] ?? 0" tone="green" />
            <x-stat-card label="Klaim Menunggu" :value="$summary['menunggu'] ?? 0" tone="amber" />
            <x-stat-card label="Klaim Ditolak" :value="$summary['ditolak'] ?? 0" tone="red" />
        </div>
    </div>
@endsection
