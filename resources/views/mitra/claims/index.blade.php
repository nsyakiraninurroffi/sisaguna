@extends('layouts.app')

@section('title', 'Riwayat Klaim')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                Riwayat Klaim Saya
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Kelola konfirmasi serah terima donasi yang telah Anda klaim.
            </p>
        </div>

        <a
            href="{{ route('mitra.donations.index') }}"
            class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
        >
            Cari Donasi Tersedia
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

    @if ($claims->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Belum ada riwayat klaim
            </h2>
            <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
                Anda belum pernah mengklaim donasi makanan. Buka daftar donasi tersedia untuk mengambil paket makanan terdekat.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('mitra.donations.index') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
                >
                    Lihat Donasi Tersedia
                </a>
            </div>
        </div>
    @else
        @php
            $statusStyles = [
                'menunggu' => ['label' => 'Menunggu', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                'selesai' => ['label' => 'Selesai', 'class' => 'bg-green-100 text-green-800 border-green-200'],
                'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-800 border-red-200'],
                'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-gray-200 text-gray-700 border-gray-300'],
            ];
        @endphp

        <div class="space-y-4">
            @foreach ($claims as $claim)
                @php
                    $statusInfo = $statusStyles[$claim->status] ?? ['label' => $claim->status, 'class' => 'bg-gray-100 text-gray-800 border-gray-200'];
                    $donation = $claim->foodDonation;
                @endphp

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusInfo['class'] }}">
                                    {{ $statusInfo['label'] }}
                                </span>
                                @if ($donation)
                                    <span class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700">
                                        Jalur: {{ $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi' }}
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                {{ $donation?->menu_name ?? 'Donasi #' . $claim->food_donation_id }}
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs sm:text-sm text-gray-600">
                                @if ($donation)
                                    <span>{{ $donation->portions }} porsi</span>
                                    <span>Asal: {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                                @endif
                                <span>
                                    Jarak:
                                    {{ $claim->distance_km !== null ? number_format((float) $claim->distance_km, 2) . ' km' : '-' }}
                                </span>
                                <span>Diklaim: {{ $claim->claimed_at->format('d/m/Y H:i') }} WIB</span>
                                @if ($claim->picked_up_at)
                                    <span>Diambil: {{ $claim->picked_up_at->format('d/m/Y H:i') }} WIB</span>
                                @endif
                            </div>

                            @if ($claim->status === 'ditolak' && $claim->reject_reason)
                                <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs sm:text-sm text-red-800">
                                    Alasan penolakan: {{ $claim->reject_reason }}
                                </p>
                            @endif
                        </div>

                        @if ($claim->status === 'menunggu')
                            <div class="flex flex-col sm:flex-row lg:flex-col items-stretch gap-3 border-t lg:border-t-0 pt-3 lg:pt-0 border-gray-100 shrink-0 lg:w-72">
                                <form method="POST" action="{{ route('mitra.claims.complete', $claim) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-800 cursor-pointer"
                                    >
                                        Tandai Selesai
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('mitra.claims.reject', $claim) }}" class="flex flex-col sm:flex-row lg:flex-col gap-2">
                                    @csrf
                                    <input
                                        type="text"
                                        name="reject_reason"
                                        required
                                        maxlength="255"
                                        placeholder="Alasan penolakan (wajib)"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs sm:text-sm text-gray-900 placeholder:text-gray-400 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/20"
                                    >
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg border border-red-600 bg-white px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 cursor-pointer shrink-0"
                                    >
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if ($claims->hasPages())
            <div class="mt-6">
                {{ $claims->links() }}
            </div>
        @endif
    @endif
@endsection
