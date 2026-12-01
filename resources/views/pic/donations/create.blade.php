@extends('layouts.app')

@section('title', 'Input Donasi Makanan')

@section('content')
    @php
        $selectedItemType = old('item_type', 'makanan_matang');
        $selectedKondisi = old('food_condition', 'tersegel');
    @endphp

    <div class="mx-auto w-full max-w-xl">
        <div class="mb-4">
            <a href="{{ route('pic.donations.index') }}" class="text-sm font-medium text-green-700 hover:underline">
                &larr; Kembali ke Daftar Donasi
            </a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 sm:p-8 shadow-sm">
            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                    Input Donasi Sisa MBG
                </h1>
                <p class="mt-1 text-sm text-gray-600">
                    Sistem menentukan jalur distribusi atau daur ulang sesuai aturan keamanan pangan BGN.
                </p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Periksa kembali isian formulir:</p>
                    <ul class="mt-1 list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('pic.donations.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div>
                    <label for="menu_name" class="block text-sm font-medium text-gray-700">
                        Nama Menu <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="menu_name"
                        name="menu_name"
                        type="text"
                        value="{{ old('menu_name') }}"
                        required
                        autofocus
                        placeholder="Contoh: Nasi Ayam Goreng & Sayur"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >
                    @error('menu_name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="portions" class="block text-sm font-medium text-gray-700">
                            Jumlah Porsi <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="portions"
                            name="portions"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="1000"
                            value="{{ old('portions') }}"
                            required
                            placeholder="1 - 1000"
                            class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                        >
                        @error('portions')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <span class="block text-sm font-medium text-gray-700">
                            Jenis Makanan <span class="text-red-600">*</span>
                        </span>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2.5 cursor-pointer has-[:checked]:border-green-700 has-[:checked]:bg-green-50">
                                <input
                                    type="radio"
                                    name="item_type"
                                    value="makanan_matang"
                                    @checked($selectedItemType === 'makanan_matang')
                                    required
                                    class="h-4 w-4 text-green-700 focus:ring-green-600"
                                >
                                <span class="text-sm font-medium text-gray-900">Makanan Matang</span>
                            </label>
                            <label class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2.5 cursor-pointer has-[:checked]:border-green-700 has-[:checked]:bg-green-50">
                                <input
                                    type="radio"
                                    name="item_type"
                                    value="kemasan"
                                    @checked($selectedItemType === 'kemasan')
                                    required
                                    class="h-4 w-4 text-green-700 focus:ring-green-600"
                                >
                                <span class="text-sm font-medium text-gray-900">Kemasan</span>
                            </label>
                        </div>
                        @error('item_type')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div id="cooked-at-field" class="{{ $selectedItemType === 'kemasan' ? 'hidden' : '' }}">
                    <label for="cooked_at" class="block text-sm font-medium text-gray-700">
                        Jam Matang (lihat label ompreng) <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="cooked_at"
                        name="cooked_at"
                        type="datetime-local"
                        value="{{ old('cooked_at', now()->format('Y-m-d\TH:i')) }}"
                        @disabled($selectedItemType === 'kemasan')
                        @required($selectedItemType === 'makanan_matang')
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >
                    <p class="mt-1 text-xs text-gray-500">
                        Lihat jam selesai dimasak pada label ompreng. Aturan BGN: batas aman konsumsi maksimal {{ intdiv($maxMenitSejakMatang, 60) }} jam ({{ $maxMenitSejakMatang }} menit) sejak matang.
                    </p>
                    @error('cooked_at')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="expiry-date-field" class="{{ $selectedItemType === 'kemasan' ? '' : 'hidden' }}">
                    <label for="expiry_date" class="block text-sm font-medium text-gray-700">
                        Tanggal Kedaluwarsa <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="expiry_date"
                        name="expiry_date"
                        type="date"
                        value="{{ old('expiry_date', now()->toDateString()) }}"
                        @disabled($selectedItemType !== 'kemasan')
                        @required($selectedItemType === 'kemasan')
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >
                    <p class="mt-1 text-xs text-gray-500">
                        Batas aman berlaku hingga akhir hari (23:59 WIB) pada tanggal kedaluwarsa kemasan.
                    </p>
                    @error('expiry_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="block text-sm font-medium text-gray-700">
                        Kondisi Makanan <span class="text-red-600">*</span>
                    </span>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @php
                            $kondisiList = [
                                'tersegel' => ['label' => 'Tersegel', 'ket' => 'Ompreng belum dibuka'],
                                'dibuka' => ['label' => 'Dibuka', 'ket' => 'Jalur daur ulang'],
                                'disajikan' => ['label' => 'Disajikan', 'ket' => 'Jalur daur ulang'],
                            ];
                        @endphp

                        @foreach ($kondisiList as $kode => $info)
                            <label class="flex items-center justify-between sm:flex-col sm:items-start gap-1 rounded-lg border border-gray-300 bg-white p-3 cursor-pointer has-[:checked]:border-green-700 has-[:checked]:bg-green-50">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="food_condition"
                                        value="{{ $kode }}"
                                        @checked($selectedKondisi === $kode)
                                        required
                                        class="h-4 w-4 text-green-700 focus:ring-green-600"
                                    >
                                    <span class="text-sm font-semibold text-gray-900">{{ $info['label'] }}</span>
                                </div>
                                <span class="text-xs text-gray-500">{{ $info['ket'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('food_condition')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-green-200 bg-green-50/70 p-4">
                    <label for="declaration_confirmed" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="declaration_confirmed"
                            name="declaration_confirmed"
                            type="checkbox"
                            value="1"
                            @checked(old('declaration_confirmed'))
                            class="mt-0.5 h-5 w-5 shrink-0 rounded border-gray-300 text-green-700 focus:ring-green-600"
                        >
                        <span class="text-sm text-gray-800">
                            <span class="font-medium">
                                Makanan disimpan tertutup, suhu ruang, dan belum melewati batas waktu.
                            </span>
                            <span class="mt-1 block text-xs text-gray-600">
                                Wajib dicentang hanya jika donasi masuk jalur distribusi (tersegel dan belum melewati batas aman).
                            </span>
                        </span>
                    </label>
                    @error('declaration_confirmed')
                        <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="photo" class="block text-sm font-medium text-gray-700">
                        Foto Makanan <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <input
                        id="photo"
                        name="photo"
                        type="file"
                        accept="image/jpeg,image/png"
                        class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-green-700 hover:file:bg-green-100"
                    >
                    <p class="mt-1 text-xs text-gray-500">Format JPG, JPEG, atau PNG. Maksimal 2 MB.</p>
                    @error('photo')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">
                        Catatan <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        placeholder="Info tambahan lokasi pengambilan atau kemasan"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <button
                        type="submit"
                        class="w-full sm:flex-1 rounded-lg bg-green-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2 cursor-pointer"
                    >
                        Simpan Donasi
                    </button>
                    <a
                        href="{{ route('pic.donations.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const radios = document.querySelectorAll('input[name="item_type"]');
            const cookedAtField = document.getElementById('cooked-at-field');
            const expiryDateField = document.getElementById('expiry-date-field');
            const cookedAtInput = document.getElementById('cooked_at');
            const expiryDateInput = document.getElementById('expiry_date');

            function syncItemTypeFields() {
                const selected = document.querySelector('input[name="item_type"]:checked');
                const isKemasan = selected && selected.value === 'kemasan';

                cookedAtField.classList.toggle('hidden', isKemasan);
                expiryDateField.classList.toggle('hidden', !isKemasan);

                cookedAtInput.disabled = isKemasan;
                cookedAtInput.required = !isKemasan;

                expiryDateInput.disabled = !isKemasan;
                expiryDateInput.required = isKemasan;
            }

            radios.forEach(function (radio) {
                radio.addEventListener('change', syncItemTypeFields);
            });

            syncItemTypeFields();
        });
    </script>
@endsection
