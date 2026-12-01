@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <div class="space-y-6">
        <x-card padding="p-6 sm:p-8">
            <span class="inline-flex items-center rounded-full bg-brand-50 border border-brand-200 px-3 py-1 text-xs font-semibold text-brand-800">
                Role: {{ $user->role }}
            </span>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
                Dashboard PIC Sekolah
            </h1>

            <p class="mt-2 text-sm sm:text-base text-gray-600">
                Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
            </p>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-6">
                <x-button variant="primary" :href="route('pic.donations.create')">
                    Input Donasi Baru
                </x-button>
                <x-button variant="secondary" :href="route('pic.donations.index')">
                    Lihat Daftar Donasi
                </x-button>
            </div>
        </x-card>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <x-stat-card label="Total Porsi" :value="number_format($summary['total_porsi'])" tone="green-soft" />
            <x-stat-card label="Tersedia" :value="$summary['per_status']['tersedia'] ?? 0" tone="green" />
            <x-stat-card label="Diklaim" :value="$summary['per_status']['diklaim'] ?? 0" />
            <x-stat-card label="Selesai" :value="$summary['per_status']['selesai'] ?? 0" tone="green" />
            <x-stat-card label="Ditolak" :value="$summary['per_status']['ditolak'] ?? 0" tone="red" />
            <x-stat-card label="Kedaluwarsa" :value="$summary['per_status']['kedaluwarsa'] ?? 0" />
        </div>

        <x-card>
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                    5 Donasi Terbaru
                </h2>
                <a href="{{ route('pic.donations.index') }}" class="text-sm font-medium text-brand-700 hover:underline">
                    Lihat Semua
                </a>
            </div>

            @if ($summary['terbaru']->isEmpty())
                <p class="text-sm text-gray-600">Belum ada donasi yang Anda catat.</p>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($summary['terbaru'] as $donation)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('pic.donations.show', $donation) }}" class="text-sm font-semibold text-gray-900 hover:text-brand-700">
                                    {{ $donation->menu_name }}
                                </a>
                                <p class="text-xs text-gray-600">
                                    {{ $donation->portions }} porsi · Jalur: {{ $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi' }}
                                </p>
                            </div>
                            <x-status-badge :status="$donation->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
