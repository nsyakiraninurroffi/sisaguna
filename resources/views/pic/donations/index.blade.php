@extends('layouts.app')

@section('title', 'Daftar Donasi Saya')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                Daftar Donasi Saya
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Pantau status penyaluran dan sisa waktu aman makanan yang Anda catat.
            </p>
        </div>

        <a
            href="{{ route('pic.donations.create') }}"
            class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
        >
            + Input Donasi
        </a>
    </div>

    @if ($donations->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Belum ada donasi makanan
            </h2>
            <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
                Anda belum mencatat sisa makanan MBG. Mulai input donasi pertama untuk menentukan jalur distribusi atau daur ulang secara otomatis.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('pic.donations.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
                >
                    Buat Donasi Pertama
                </a>
            </div>
        </div>
    @else
        @php
            $statusStyles = [
                'tersedia' => ['label' => 'Tersedia', 'class' => 'bg-green-100 text-green-800 border-green-200'],
                'diklaim' => ['label' => 'Diklaim', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
                'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
                'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-800 border-red-200'],
                'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'class' => 'bg-gray-200 text-gray-700 border-gray-300'],
            ];

            $routeStyles = [
                'distribusi' => ['label' => 'Distribusi', 'class' => 'bg-green-50 text-green-700 border-green-200'],
                'daur_ulang' => ['label' => 'Daur Ulang', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            ];
        @endphp

        <div class="space-y-4">
            @foreach ($donations as $donation)
                @php
                    $statusInfo = $statusStyles[$donation->status] ?? ['label' => $donation->status, 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
                    $routeInfo = $routeStyles[$donation->route] ?? ['label' => $donation->route, 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
                    $sisaMenit = $foodSafetyService->sisaMenitAmbil($donation);
                    $jenisLabel = ($donation->item_type ?? 'makanan_matang') === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
                    $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Sisa waktu aman';
                @endphp

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusInfo['class'] }}">
                                    {{ $statusInfo['label'] }}
                                </span>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $routeInfo['class'] }}">
                                    Jalur: {{ $routeInfo['label'] }}
                                </span>
                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ $jenisLabel }}
                                </span>
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                <a href="{{ route('pic.donations.show', $donation) }}" class="hover:text-green-700">
                                    {{ $donation->menu_name }}
                                </a>
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs sm:text-sm text-gray-600">
                                <span>{{ $donation->portions }} porsi</span>
                                <span>Kondisi: {{ ucfirst($donation->food_condition) }}</span>
                                @if (($donation->item_type ?? 'makanan_matang') === 'kemasan' && $donation->expiry_date)
                                    <span>Kedaluwarsa: {{ $donation->expiry_date->format('d/m/Y') }}</span>
                                @elseif ($donation->cooked_at)
                                    <span>Matang: {{ $donation->cooked_at->format('d/m/Y H:i') }} WIB</span>
                                @else
                                    <span>Disajikan: {{ $donation->served_at->format('d/m/Y H:i') }} WIB</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-3 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100 shrink-0">
                            <div class="text-left md:text-right">
                                <p class="text-xs text-gray-500">{{ $labelBatas }}</p>
                                <p class="text-sm font-semibold {{ $sisaMenit > 0 ? 'text-green-700' : 'text-gray-600' }}">
                                    @if ($sisaMenit > 0)
                                        {{ $sisaMenit }} menit
                                    @else
                                        0 menit (lewat batas)
                                    @endif
                                </p>
                            </div>

                            <a
                                href="{{ route('pic.donations.show', $donation) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-green-700 transition hover:bg-green-50"
                            >
                                Detail
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($donations->hasPages())
            <div class="mt-6">
                {{ $donations->links() }}
            </div>
        @endif
    @endif
@endsection
