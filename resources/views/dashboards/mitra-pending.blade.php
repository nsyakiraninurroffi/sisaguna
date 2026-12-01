@extends('layouts.app')

@section('title', 'Menunggu Verifikasi Admin')

@section('content')
    <div class="mx-auto max-w-2xl rounded-xl border border-green-200 bg-white p-6 sm:p-8 shadow-sm">
        <span class="inline-flex items-center rounded-full bg-green-50 border border-green-200 px-3 py-1 text-xs font-semibold text-green-700">
            Role: {{ $user->role }}
        </span>

        <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-900">
            Menunggu verifikasi admin
        </h1>

        <p class="mt-2 text-sm sm:text-base text-gray-600">
            Halo <span class="font-semibold text-gray-900">{{ $user->name }}</span>, akun mitra Anda belum diverifikasi oleh admin sehingga belum dapat mengakses fitur klaim.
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
    </div>
@endsection
