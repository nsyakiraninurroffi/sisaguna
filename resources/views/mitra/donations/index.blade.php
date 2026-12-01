@extends('layouts.app')

@section('title', 'Donasi Tersedia')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                Donasi Tersedia
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Menampilkan donasi jalur {{ auth()->user()->mitra_type === 'daur_ulang' ? 'daur ulang' : 'distribusi' }} yang masih dalam batas waktu aman, diurutkan terdekat.
            </p>
        </div>

        <a
            href="{{ route('mitra.claims.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50"
        >
            Riwayat Klaim Saya
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($donations->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Belum ada donasi tersedia saat ini
            </h2>
            <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
                Saat ini belum ada donasi aktif yang sesuai dengan tipe kemitraan Anda. Silakan periksa kembali secara berkala atau cek riwayat klaim Anda.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('mitra.claims.index') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
                >
                    Lihat Riwayat Klaim
                </a>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($donations as $donation)
                @php
                    $sisaMenit = $foodSafetyService->sisaMenit($donation->safe_until);
                    $jenisLabel = ($donation->item_type ?? 'makanan_matang') === 'kemasan' ? 'Kemasan' : 'Makanan Matang';
                    $jalurLabel = $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
                @endphp

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">
                                    Jalur: {{ $jalurLabel }}
                                </span>
                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ $jenisLabel }}
                                </span>
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                {{ $donation->menu_name }}
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs sm:text-sm text-gray-600">
                                <span class="font-medium text-gray-900">{{ $donation->portions }} porsi</span>
                                <span>
                                    Jarak:
                                    @if ($donation->distance_km !== null)
                                        <span class="font-semibold text-gray-900">{{ number_format((float) $donation->distance_km, 2) }} km</span>
                                    @else
                                        <span>-</span>
                                    @endif
                                </span>
                                <span>Asal: {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                            </div>
                        </div>

                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-3 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100 shrink-0">
                            <div class="text-left md:text-right">
                                <p class="text-xs text-gray-500">Sisa waktu aman</p>
                                <p class="text-sm font-semibold text-green-700">
                                    {{ $sisaMenit }} menit
                                </p>
                                <p class="text-xs text-gray-500">
                                    Hingga {{ $donation->safe_until->format('d/m/Y H:i') }} WIB
                                </p>
                            </div>

                            <form method="POST" action="{{ route('mitra.donations.claim', $donation) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2 cursor-pointer"
                                >
                                    Klaim
                                </button>
                            </form>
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
