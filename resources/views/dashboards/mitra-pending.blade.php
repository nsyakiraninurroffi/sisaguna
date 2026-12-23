@extends('layouts.app')

@section('title', 'Menunggu Verifikasi Admin')
@section('live', 'halaman')

@section('content')
    <div class="mx-auto max-w-2xl py-4 sm:py-8">
        <x-card padding="p-6 sm:p-8" class="border-accent-200">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-accent-100 text-accent-800" aria-hidden="true">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                    </svg>
                </span>
                <div>
                    <x-status-badge status="belum_terverifikasi" label="Menunggu Verifikasi" />
                    <h1 class="mt-2.5 text-xl sm:text-2xl font-bold text-gray-900">
                        Menunggu verifikasi admin
                    </h1>
                </div>
            </div>

            <p class="mt-4 text-sm sm:text-base text-gray-700 leading-relaxed">
                Halo <span class="font-bold text-gray-900">{{ $user->name }}</span>, akun mitra Anda belum diverifikasi oleh admin sehingga belum dapat mengakses fitur klaim donasi. Setelah admin menyetujui akun Anda, daftar donasi terdekat akan otomatis tersedia.
            </p>

            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-cream-200 pt-6 text-sm">
                <div>
                    <dt class="text-gray-600">Nama Pengguna</dt>
                    <dd class="mt-1 font-bold text-gray-900">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">Peran Akun</dt>
                    <dd class="mt-1 font-bold text-gray-900">{{ $user->role_label }}</dd>
                </div>
            </dl>
        </x-card>
    </div>
@endsection
