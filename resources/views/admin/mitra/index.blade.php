@extends('layouts.app')

@section('title', 'Kelola Verifikasi Mitra')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                Daftar Mitra
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Verifikasi atau cabut verifikasi akun mitra penyalur dan daur ulang.
            </p>
        </div>

        <a
            href="{{ route('admin.logs.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50"
        >
            Lihat Log Aktivitas
        </a>
    </div>

    @if ($mitras->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Belum ada mitra terdaftar
            </h2>
            <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
                Saat ini belum terdapat akun pengguna dengan peran mitra di sistem.
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($mitras as $mitra)
                @php
                    $tipeLabel = $mitra->mitra_type === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
                @endphp

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($mitra->is_verified)
                                    <span class="inline-flex items-center rounded-full border border-green-200 bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">
                                        Terverifikasi
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        Belum Terverifikasi
                                    </span>
                                @endif

                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    Tipe: {{ $tipeLabel }}
                                </span>
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                                {{ $mitra->organization_name ?: $mitra->name }}
                            </h2>

                            <div class="space-y-1 text-xs sm:text-sm text-gray-600">
                                <p>Penanggung jawab: {{ $mitra->name }} ({{ $mitra->email }})</p>
                                <p>Alamat: {{ $mitra->address ?: '-' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100 shrink-0">
                            @if ($mitra->is_verified)
                                <form method="POST" action="{{ route('admin.mitra.revoke', $mitra) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg border border-red-600 bg-white px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 cursor-pointer"
                                    >
                                        Cabut Verifikasi
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.mitra.verify', $mitra) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-800 cursor-pointer"
                                    >
                                        Verifikasi
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($mitras->hasPages())
            <div class="mt-6">
                {{ $mitras->links() }}
            </div>
        @endif
    @endif
@endsection
