@extends('layouts.app')

@section('title', 'Ganti Kata Sandi')

@section('content')
    <div class="mx-auto w-full max-w-xl">
        <x-page-header
            title="Ganti Kata Sandi"
            subtitle="Gunakan kata sandi unik minimal 8 karakter berisi huruf dan angka. Setelah diganti, perangkat lain akan keluar otomatis."
        />

        <x-card padding="p-5 sm:p-8">
            @if ($errors->any())
                <x-alert type="error" title="Periksa kembali isian Anda:" class="mb-6">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form method="POST" action="{{ route('account.password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-input name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" :required="true" />
                <x-input name="password" label="Kata sandi baru" type="password" autocomplete="new-password" :required="true" hint="Minimal 8 karakter, memuat huruf dan angka, dan berbeda dari yang lama." />
                <x-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" :required="true" />

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" :href="url()->previous() !== url()->current() ? url()->previous() : route('home')">Batal</x-button>
                    <x-button variant="primary" type="submit" loading-text="Menyimpan...">Simpan Kata Sandi</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
