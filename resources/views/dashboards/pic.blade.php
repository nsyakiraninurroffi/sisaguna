@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
            <span class="inline-flex items-center rounded-full bg-green-50 border border-green-200 px-3 py-1 text-xs font-semibold text-green-700">
                Role: {{ $user->role }}
            </span>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
                Dashboard PIC Sekolah
            </h1>

            <p class="mt-2 text-sm sm:text-base text-gray-600">
                Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
            </p>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-6">
                <a
                    href="{{ route('pic.donations.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
                >
                    Input Donasi Baru
                </a>
                <a
                    href="{{ route('pic.donations.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
                >
                    Lihat Daftar Donasi
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="rounded-xl border border-green-200 bg-green-50/60 p-4 shadow-sm">
                <p class="text-xs font-medium text-green-800">Total Porsi</p>
                <p class="mt-1 text-xl font-bold text-green-900">{{ number_format($summary['total_porsi']) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Tersedia</p>
                <p class="mt-1 text-xl font-bold text-gray-900">{{ $summary['per_status']['tersedia'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Diklaim</p>
                <p class="mt-1 text-xl font-bold text-gray-900">{{ $summary['per_status']['diklaim'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Selesai</p>
                <p class="mt-1 text-xl font-bold text-green-700">{{ $summary['per_status']['selesai'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Ditolak</p>
                <p class="mt-1 text-xl font-bold text-red-700">{{ $summary['per_status']['ditolak'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Kedaluwarsa</p>
                <p class="mt-1 text-xl font-bold text-gray-600">{{ $summary['per_status']['kedaluwarsa'] ?? 0 }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                    5 Donasi Terbaru
                </h2>
                <a href="{{ route('pic.donations.index') }}" class="text-sm font-medium text-green-700 hover:underline">
                    Lihat Semua
                </a>
            </div>

            @if ($summary['terbaru']->isEmpty())
                <p class="text-sm text-gray-500">Belum ada donasi yang Anda catat.</p>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($summary['terbaru'] as $donation)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <a href="{{ route('pic.donations.show', $donation) }}" class="text-sm font-semibold text-gray-900 hover:text-green-700">
                                    {{ $donation->menu_name }}
                                </a>
                                <p class="text-xs text-gray-500">
                                    {{ $donation->portions }} porsi · Jalur: {{ $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi' }}
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-semibold text-gray-700">
                                {{ ucfirst($donation->status) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
