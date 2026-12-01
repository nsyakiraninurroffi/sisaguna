@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
        <span class="inline-flex items-center rounded-full bg-green-50 border border-green-200 px-3 py-1 text-xs font-semibold text-green-700">
            Role: {{ $user->role }}
        </span>

        <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
            Dashboard PIC Sekolah
        </h1>

        <p class="mt-2 text-sm sm:text-base text-gray-600">
            Selamat datang, <span class="font-semibold text-gray-900">{{ $user->name }}</span>.
        </p>

        <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-100 pt-6 text-sm">
            <div>
                <dt class="text-gray-500">Nama Pengguna</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Role</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $user->role }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-6">
            <a
                href="{{ route('pic.donations.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
            >
                Input Donasi Baru
            </a>
            <a
                href="{{ route('pic.donations.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 transition hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
            >
                Lihat Daftar Donasi
            </a>
        </div>
    </div>
@endsection
