@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Daftar Donasi Saya')

@section('content')
    @php
        $donasiMendesak = $donations->getCollection()
            ->where('status', 'tersedia')
            ->filter(fn ($donation): bool => $foodSafetyService->sisaMenitAmbil($donation) < 30)
            ->values();
    @endphp

    <x-page-header
        title="Daftar Donasi Saya"
        subtitle="Pantau status penyaluran, jalur keamanan pangan, dan sisa waktu pengambilan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('pic.dashboard')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="glass-primary" :href="route('pic.donations.create')">
                + Catat Sisa MBG
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($donasiMendesak->isNotEmpty())
        <x-alert type="error" title="Perlu tindakan segera: Donasi hampir melewati batas waktu" class="mb-5">
            Ada @angka($donasiMendesak->count()) donasi berstatus <strong>Tersedia</strong> dengan sisa waktu di bawah 30 menit:
            {{ $donasiMendesak->pluck('menu_name')->join(', ') }}.
        </x-alert>
    @endif

    @if ($donations->isEmpty())
        <x-empty-state
            title="Belum ada donasi makanan"
            description="Anda belum mencatat surplus ompreng MBG. Mulai input donasi pertama untuk menentukan jalur distribusi atau daur ulang secara otomatis."
        >
            <x-button variant="glass-primary" :href="route('pic.donations.create')">
                Catat Sisa MBG Pertama
            </x-button>
        </x-empty-state>
    @else
        <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($donations as $donation)
                <x-donation-card
                    :donation="$donation"
                    :food-safety-service="$foodSafetyService"
                    mode="pic"
                />
            @endforeach
        </div>

        @if ($donations->hasPages())
            <div class="mt-6">
                {{ $donations->links() }}
            </div>
        @endif
    @endif
@endsection
