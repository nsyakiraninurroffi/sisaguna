@extends('layouts.app')

@section('title', 'Masuk')

@section('guest_header')
    <header class="sticky top-0 z-30 glass-strong rounded-none border-x-0 border-t-0">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-brand-700 text-white" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c4.5 2.5 7 6.5 7 11a7 7 0 1 1-14 0c0-4.5 2.5-8.5 7-11Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold text-brand-900 leading-none">{{ config('app.name', 'SisaGuna') }}</p>
                    <p class="truncate text-[11px] text-gray-600 mt-0.5">Sisa MBG, jadi guna.</p>
                </div>
            </a>

            <a href="{{ route('home') }}" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-brand-800 hover:underline">
                &larr; Beranda
            </a>
        </div>
    </header>
@endsection

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Kolom Kiri (Desktop): Nilai & Ilustrasi Hangat --}}
            <div class="hidden lg:flex lg:col-span-5 flex-col justify-between rounded-3xl border border-brand-200 bg-gradient-to-br from-brand-800 via-brand-700 to-brand-900 p-8 text-white shadow-[var(--shadow-elevated)] space-y-8">
                <div class="space-y-4">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-brand-50">
                        {{ config('app.name', 'SisaGuna') }} · Penyaluran MBG
                    </span>
                    <h2 class="text-2xl font-bold leading-snug">
                        Sisa MBG, jadi guna.
                    </h2>
                    <p class="text-sm text-brand-100 leading-relaxed">
                        Platform kolaborasi sekolah, panti asuhan, dan mitra daur ulang untuk memastikan makanan bergizi sekolah tersalurkan tepat waktu dan aman.
                    </p>
                </div>

                {{-- Ilustrasi SVG Ringkas --}}
                <div class="rounded-2xl bg-white/10 p-4 border border-white/15">
                    <svg viewBox="0 0 280 120" class="w-full h-auto" aria-hidden="true">
                        <circle cx="48" cy="60" r="28" fill="#dff2e5" fill-opacity="0.22" />
                        <path d="M35 62c0 8.5 5.8 15 13 15s13-6.5 13-15H35Z" fill="#ffffff" />
                        <path d="M48 39c3 1.8 4.5 4.2 4.5 6.8a4.5 4.5 0 1 1-9 0c0-2.6 1.5-5 4.5-6.8Z" fill="#ffc694" />
                        <path d="M84 60h48" stroke="#ffffff" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round" />
                        <rect x="142" y="34" width="114" height="52" rx="12" fill="#ffffff" fill-opacity="0.95" />
                        <rect x="156" y="47" width="58" height="7" rx="3.5" fill="#165b3c" />
                        <rect x="156" y="61" width="84" height="6" rx="3" fill="#6b7280" />
                    </svg>
                </div>

                <ul class="space-y-3 text-xs text-brand-50">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white font-bold" aria-hidden="true">✓</span>
                        <span>Pemilahan jalur otomatis mengacu batas aman 4 jam BGN</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white font-bold" aria-hidden="true">✓</span>
                        <span>Pencocokan jarak terdekat antara sekolah dan mitra</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white font-bold" aria-hidden="true">✓</span>
                        <span>Riwayat serah terima tercatat rapi hingga ekspor laporan CSV</span>
                    </li>
                </ul>
            </div>

            {{-- Kolom Kanan: Form Masuk + Chip Akun Demo (khusus APP_ENV=local) --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card variant="glass" padding="p-6 sm:p-8">
                    <div class="mb-6">
                        <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-900">
                            {{ config('app.name', 'SisaGuna') }}
                        </span>
                        <h1 class="mt-3 text-xl sm:text-2xl font-bold text-brand-900">
                            Masuk ke {{ config('app.name', 'SisaGuna') }}
                        </h1>
                        <p class="mt-1 text-sm font-medium text-brand-800">
                            Sisa MBG, jadi guna. Masukkan email dan kata sandi akun sekolah, mitra, atau admin Anda.
                        </p>
                    </div>

                    @if ($errors->any())
                        <x-alert type="error" title="Belum dapat masuk" class="mb-5">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                        @csrf

                        <x-input
                            name="email"
                            label="Email"
                            type="email"
                            :required="true"
                            autofocus
                            autocomplete="email"
                            placeholder="nama@contoh.id"
                        />

                        <x-input
                            name="password"
                            label="Kata Sandi"
                            type="password"
                            :required="true"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                        />

                        <div class="flex items-center min-h-[44px]">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                class="h-5 w-5 rounded border-cream-300 text-brand-700 focus:ring-brand-700"
                            >
                            <label for="remember" class="ml-2.5 block text-sm text-gray-800 cursor-pointer">
                                Ingat saya di perangkat ini
                            </label>
                        </div>

                        <x-button variant="glass-primary" size="lg" type="submit" class="w-full" loading-text="Memproses...">
                            Masuk
                        </x-button>
                    </form>
                </x-card>

                @if (app()->environment('local'))
                    @php
                        $demoAccounts = [
                            ['label' => 'Admin', 'email' => 'admin@foodrescue.test', 'role' => 'Kelola mitra & laporan'],
                            ['label' => 'PIC Sekolah', 'email' => 'pic@foodrescue.test', 'role' => 'Catat sisa MBG'],
                            ['label' => 'Mitra Distribusi 1', 'email' => 'distribusi1@foodrescue.test', 'role' => 'Klaim konsumsi'],
                            ['label' => 'Mitra Distribusi 2', 'email' => 'distribusi2@foodrescue.test', 'role' => 'Klaim konsumsi'],
                            ['label' => 'Mitra Daur Ulang', 'email' => 'daurulang@foodrescue.test', 'role' => 'Kompos & pakan'],
                            ['label' => 'Mitra Baru', 'email' => 'mitra.baru@foodrescue.test', 'role' => 'Menunggu verifikasi'],
                        ];
                    @endphp

                    <x-card padding="p-5 sm:p-6" class="bg-cream-100/80 border-cream-300">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-gray-900">
                                Akun Demo Lokal (Password: password)
                            </h2>
                            <span class="text-[11px] font-semibold text-brand-800 bg-brand-100 px-2.5 py-0.5 rounded-full">
                                Klik chip untuk isi otomatis
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-gray-600">
                            Hanya tampil saat APP_ENV=local untuk mempermudah pengujian cepat.
                        </p>

                        <p id="demo-chip-status" class="hidden mt-3 rounded-lg bg-brand-50 border border-brand-200 px-3 py-2 text-xs font-semibold text-brand-900"></p>

                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($demoAccounts as $demo)
                                <button
                                    type="button"
                                    data-demo-email="{{ $demo['email'] }}"
                                    data-demo-password="password"
                                    data-demo-label="{{ $demo['label'] }}"
                                    class="sg-transition flex flex-col items-start justify-center min-h-[44px] rounded-xl border border-cream-300 bg-white px-3.5 py-2.5 text-left hover:border-brand-600 hover:bg-brand-50 cursor-pointer"
                                >
                                    <span class="text-xs font-bold text-gray-900">{{ $demo['label'] }} · <span class="font-medium text-brand-700">{{ $demo['role'] }}</span></span>
                                    <span class="mt-0.5 text-[11px] font-mono text-gray-600 break-all">{{ $demo['email'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection
