@extends('layouts.app')

@section('title', 'Kelola Verifikasi Mitra')

@section('content')
    <x-page-header
        title="Daftar Mitra"
        subtitle="Verifikasi atau cabut verifikasi akun mitra penyalur dan daur ulang agar penyaluran tetap aman."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ]"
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
        {{-- Tampilan Kartu Mobile / Tablet --}}
        <div data-stagger-group class="space-y-4 lg:hidden">
            @foreach ($mitras as $mitra)
                @php
                    $tipeLabel = $mitra->mitra_type === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
                @endphp

                <x-card as="article" data-stagger-item>
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-badge :status="$mitra->is_verified ? 'terverifikasi' : 'belum_terverifikasi'" />
                            <span class="inline-flex items-center rounded-full border border-cream-300 bg-cream-100 px-2.5 py-0.5 text-xs font-semibold text-gray-800">
                                {{ $tipeLabel }}
                            </span>
                        </div>

                        <h2 class="text-base font-bold text-gray-900">
                            {{ $mitra->organization_name ?: $mitra->name }}
                        </h2>

                        <div class="space-y-1 text-xs sm:text-sm text-gray-600">
                            <p>Penanggung jawab: {{ $mitra->name }} ({{ $mitra->email }})</p>
                            <p>Alamat: {{ $mitra->address ?: '-' }}</p>
                        </div>

                        <div class="pt-2 border-t border-cream-200">
                            @if ($mitra->is_verified)
                                <form method="POST" action="{{ route('admin.mitra.revoke', $mitra) }}">
                                    @csrf
                                    <x-button
                                        variant="danger"
                                        type="submit"
                                        class="w-full"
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
                                        class="w-full"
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

        {{-- Tampilan Tabel Desktop (tanpa efek kaca demi keterbacaan tabel panjang) --}}
        <x-card padding="p-0 overflow-hidden" class="hidden lg:block">
            <div class="overflow-x-auto">
                <table id="admin-mitra-table" class="w-full text-left text-sm">
                    <thead class="bg-cream-100 border-b border-cream-200 text-xs font-bold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Organisasi &amp; Penanggung Jawab</th>
                            <th scope="col" class="px-5 py-3.5">Tipe</th>
                            <th scope="col" class="px-5 py-3.5">Alamat</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-stagger-group class="divide-y divide-cream-200 bg-white">
                        @foreach ($mitras as $mitra)
                            @php
                                $tipeLabel = $mitra->mitra_type === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
                            @endphp
                            <tr data-stagger-item class="hover:bg-cream-50/70 sg-transition">
                                <td class="px-5 py-4 align-top">
                                    <p class="font-bold text-gray-900">{{ $mitra->organization_name ?: $mitra->name }}</p>
                                    <p class="text-xs text-gray-600 mt-0.5">{{ $mitra->name }} · {{ $mitra->email }}</p>
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full border border-cream-300 bg-cream-100 px-2.5 py-0.5 text-xs font-semibold text-gray-800">
                                        {{ $tipeLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-top text-xs text-gray-600 max-w-xs">
                                    {{ $mitra->address ?: '-' }}
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <x-status-badge :status="$mitra->is_verified ? 'terverifikasi' : 'belum_terverifikasi'" />
                                </td>
                                <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                    @if ($mitra->is_verified)
                                        <form method="POST" action="{{ route('admin.mitra.revoke', $mitra) }}" class="inline">
                                            @csrf
                                            <x-button
                                                variant="danger"
                                                size="sm"
                                                type="submit"
                                                loading-text="Memproses..."
                                                confirm="Yakin ingin mencabut verifikasi mitra ini? Mitra tidak akan bisa mengklaim donasi lagi."
                                            >
                                                Cabut Verifikasi
                                            </x-button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.mitra.verify', $mitra) }}" class="inline">
                                            @csrf
                                            <x-button
                                                variant="primary"
                                                size="sm"
                                                type="submit"
                                                loading-text="Memproses..."
                                            >
                                                Verifikasi
                                            </x-button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        @if ($mitras->hasPages())
            <div class="mt-6">
                {{ $mitras->links() }}
            </div>
        @endif
    @endif
@endsection
