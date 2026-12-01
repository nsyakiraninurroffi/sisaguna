@extends('layouts.app')

@section('title', 'Dashboard Mitra')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <span class="inline-flex items-center rounded-full bg-green-50 border border-green-200 px-3 py-1 text-xs font-semibold text-green-700">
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
                    <dt class="text-gray-500">Nama Pengguna</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Role</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->role }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Tipe Mitra</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $user->mitra_type ?? '-' }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-6">
                <a
                    href="{{ route('mitra.donations.index') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
                >
                    Lihat Donasi Tersedia
                </a>
                <a
                    href="{{ route('mitra.claims.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
                >
                    Riwayat Klaim
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl border border-green-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-green-700">Klaim Selesai</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['selesai'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Klaim Menunggu</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['menunggu'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-red-700">Klaim Ditolak</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['ditolak'] ?? 0 }}</p>
            </div>
        </div>
    </div>
@endsection
