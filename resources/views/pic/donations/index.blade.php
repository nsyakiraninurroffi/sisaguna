@extends('layouts.app')

@section('title', 'Daftar Donasi Saya')

@section('content')
    <x-page-header
        title="Daftar Donasi Saya"
        subtitle="Pantau status penyaluran, jalur keamanan pangan, dan sisa waktu pengambilan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('pic.dashboard')],
            ['label' => 'Donasi Saya'],
        ]"
    >
        <x-slot:actions>
            <x-button variant="primary" :href="route('pic.donations.create')">
                + Catat Sisa MBG
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($donations->isEmpty())
        <x-empty-state
            title="Belum ada donasi makanan"
            description="Anda belum mencatat sisa makanan MBG. Mulai input donasi pertama untuk menentukan jalur distribusi atau daur ulang secara otomatis."
        >
            <x-button variant="primary" :href="route('pic.donations.create')">
                Catat Sisa MBG Pertama
            </x-button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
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
