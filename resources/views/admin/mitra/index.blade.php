@extends('layouts.app')

@section('title', 'Kelola Verifikasi Mitra')

@section('content')
    <x-page-header
        title="Daftar Mitra"
        subtitle="Verifikasi atau cabut verifikasi akun mitra penyalur dan daur ulang."
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('admin.logs.index')">
                Lihat Log Aktivitas
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($mitras->isEmpty())
        <x-empty-state
            title="Belum ada mitra terdaftar"
            description="Saat ini belum terdapat akun pengguna dengan peran mitra di sistem."
        />
    @else
        <div class="space-y-4">
            @foreach ($mitras as $mitra)
                @php
                    $tipeLabel = $mitra->mitra_type === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
                @endphp

                <x-card as="article">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$mitra->is_verified ? 'terverifikasi' : 'belum_terverifikasi'" />

                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-800">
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
                                    <x-button
                                        variant="danger"
                                        type="submit"
                                        loading-text="Memproses..."
                                        confirm="Yakin ingin mencabut verifikasi mitra ini? Mitra tidak akan bisa mengklaim donasi lagi."
                                    >
                                        Cabut Verifikasi
                                    </x-button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.mitra.verify', $mitra) }}">
                                    @csrf
                                    <x-button
                                        variant="primary"
                                        type="submit"
                                        loading-text="Memproses..."
                                    >
                                        Verifikasi
                                    </x-button>
                                </form>
                            @endif
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>

        @if ($mitras->hasPages())
            <div class="mt-6">
                {{ $mitras->links() }}
            </div>
        @endif
    @endif
@endsection
