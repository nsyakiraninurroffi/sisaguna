@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="mx-auto w-full max-w-md space-y-6">
        <x-card padding="p-6 sm:p-8">
            <div class="mb-6">
                <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">
                    {{ config('app.name', 'SisaGuna') }}
                </span>
                <h1 class="mt-3 text-xl sm:text-2xl font-bold text-gray-900">
                    Masuk ke {{ config('app.name', 'SisaGuna') }}
                </h1>
                <p class="mt-1 text-sm text-gray-600">
                    Sisa MBG, jadi guna. Masuk untuk mengelola atau menyalurkan makanan sekolah.
                </p>
            </div>

            @if ($errors->any())
                <x-alert type="error" title="Terjadi kesalahan saat masuk" class="mb-5">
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
                        class="h-5 w-5 rounded border-gray-300 text-brand-700 focus:ring-brand-700"
                    >
                    <label for="remember" class="ml-2.5 block text-sm text-gray-800 cursor-pointer">
                        Ingat saya
                    </label>
                </div>

                <x-button variant="primary" size="lg" type="submit" class="w-full" loading-text="Memproses...">
                    Masuk
                </x-button>
            </form>
        </x-card>

        @if (app()->environment('local'))
            <x-card padding="p-5 sm:p-6" class="bg-brand-50/40 border-brand-200">
                <h2 class="text-sm font-semibold text-gray-900">
                    Akun Demo Lokal (Password: password)
                </h2>
                <p class="mt-1 text-xs text-gray-600">
                    Hanya tampil saat APP_ENV=local untuk keperluan uji coba.
                </p>

                <dl class="mt-3 space-y-2 text-xs text-gray-700">
                    <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-1.5">
                        <dt class="font-semibold text-gray-900">Admin</dt>
                        <dd class="font-mono">admin@foodrescue.test</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-1.5">
                        <dt class="font-semibold text-gray-900">PIC Sekolah</dt>
                        <dd class="font-mono">pic@foodrescue.test</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-1.5">
                        <dt class="font-semibold text-gray-900">Mitra Distribusi 1</dt>
                        <dd class="font-mono">distribusi1@foodrescue.test</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-1.5">
                        <dt class="font-semibold text-gray-900">Mitra Distribusi 2</dt>
                        <dd class="font-mono">distribusi2@foodrescue.test</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200 pb-1.5">
                        <dt class="font-semibold text-gray-900">Mitra Daur Ulang</dt>
                        <dd class="font-mono">daurulang@foodrescue.test</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2">
                        <dt class="font-semibold text-gray-900">Mitra Belum Verifikasi</dt>
                        <dd class="font-mono">mitra.baru@foodrescue.test</dd>
                    </div>
                </dl>
            </x-card>
        @endif
    </div>
@endsection
