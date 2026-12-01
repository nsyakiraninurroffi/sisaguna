@extends('layouts.app')

@section('title', 'Input Donasi Makanan')

@section('content')
    @php
        $selectedItemType = old('item_type', 'makanan_matang');
        $selectedKondisi = old('food_condition', 'tersegel');
    @endphp

    <div class="mx-auto w-full max-w-xl">
        <div class="mb-4">
            <a href="{{ route('pic.donations.index') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-brand-700 hover:underline">
                &larr; Kembali ke Daftar Donasi
            </a>
        </div>

        <x-card padding="p-5 sm:p-8">
            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                    Input Donasi Sisa MBG
                </h1>
                <p class="mt-1 text-sm text-gray-600">
                    Sistem menentukan jalur distribusi atau daur ulang sesuai aturan keamanan pangan BGN.
                </p>
            </div>

            @if ($errors->any())
                <x-alert type="error" title="Periksa kembali isian formulir:" class="mb-5">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form method="POST" action="{{ route('pic.donations.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <x-input
                    name="menu_name"
                    label="Nama Menu"
                    :required="true"
                    autofocus
                    placeholder="Contoh: Nasi Ayam Goreng & Sayur"
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input
                        name="portions"
                        label="Jumlah Porsi"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        max="1000"
                        :required="true"
                        placeholder="1 - 1000"
                    />

                    <div>
                        <span class="block text-sm font-medium text-gray-800">
                            Jenis Makanan <span class="text-red-700" aria-hidden="true">*</span>
                        </span>
                        <div class="mt-1.5 grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 min-h-[44px] rounded-lg border border-gray-300 bg-white px-3 py-2 cursor-pointer has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <input
                                    type="radio"
                                    name="item_type"
                                    value="makanan_matang"
                                    @checked($selectedItemType === 'makanan_matang')
                                    required
                                    class="h-4 w-4 text-brand-700 focus:ring-brand-700"
                                >
                                <span class="text-sm font-medium text-gray-900">Makanan Matang</span>
                            </label>
                            <label class="flex items-center gap-2 min-h-[44px] rounded-lg border border-gray-300 bg-white px-3 py-2 cursor-pointer has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <input
                                    type="radio"
                                    name="item_type"
                                    value="kemasan"
                                    @checked($selectedItemType === 'kemasan')
                                    required
                                    class="h-4 w-4 text-brand-700 focus:ring-brand-700"
                                >
                                <span class="text-sm font-medium text-gray-900">Kemasan</span>
                            </label>
                        </div>
                        @error('item_type')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div id="cooked-at-field" class="{{ $selectedItemType === 'kemasan' ? 'hidden' : '' }}">
                    <x-input
                        name="cooked_at"
                        label="Jam Matang (lihat label ompreng)"
                        type="datetime-local"
                        :value="now()->format('Y-m-d\TH:i')"
                        :required="$selectedItemType === 'makanan_matang'"
                        :disabled="$selectedItemType === 'kemasan'"
                        :hint="'Lihat jam selesai dimasak pada label ompreng. Aturan BGN: batas aman konsumsi maksimal ' . intdiv($maxMenitSejakMatang, 60) . ' jam (' . $maxMenitSejakMatang . ' menit) sejak matang.'"
                    />
                </div>

                <div id="expiry-date-field" class="{{ $selectedItemType === 'kemasan' ? '' : 'hidden' }}">
                    <x-input
                        name="expiry_date"
                        label="Tanggal Kedaluwarsa"
                        type="date"
                        :value="now()->toDateString()"
                        :required="$selectedItemType === 'kemasan'"
                        :disabled="$selectedItemType !== 'kemasan'"
                        hint="Batas aman berlaku hingga akhir hari (23:59 WIB) pada tanggal kedaluwarsa kemasan."
                    />
                </div>

                <div>
                    <span class="block text-sm font-medium text-gray-800">
                        Kondisi Makanan <span class="text-red-700" aria-hidden="true">*</span>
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
                            <label class="flex items-center justify-between sm:flex-col sm:items-start gap-1 min-h-[44px] rounded-lg border border-gray-300 bg-white p-3 cursor-pointer has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="food_condition"
                                        value="{{ $kode }}"
                                        @checked($selectedKondisi === $kode)
                                        required
                                        class="h-4 w-4 text-brand-700 focus:ring-brand-700"
                                    >
                                    <span class="text-sm font-semibold text-gray-900">{{ $info['label'] }}</span>
                                </div>
                                <span class="text-xs text-gray-600">{{ $info['ket'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('food_condition')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-brand-200 bg-brand-50/70 p-4">
                    <label for="declaration_confirmed" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="declaration_confirmed"
                            name="declaration_confirmed"
                            type="checkbox"
                            value="1"
                            @checked(old('declaration_confirmed'))
                            class="mt-0.5 h-5 w-5 shrink-0 rounded border-gray-300 text-brand-700 focus:ring-brand-700"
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
                        <p role="alert" class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-input
                    name="photo"
                    label="Foto Makanan"
                    type="file"
                    :optional="true"
                    accept="image/jpeg,image/png"
                    hint="Format JPG, JPEG, atau PNG. Maksimal 2 MB."
                />

                <x-input
                    name="notes"
                    label="Catatan"
                    type="textarea"
                    :optional="true"
                    rows="2"
                    placeholder="Info tambahan lokasi pengambilan atau kemasan"
                />

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <x-button variant="primary" size="lg" type="submit" class="w-full sm:flex-1" loading-text="Memproses...">
                        Simpan Donasi
                    </x-button>
                    <x-button variant="secondary" size="lg" :href="route('pic.donations.index')">
                        Batal
                    </x-button>
                </div>
            </form>
        </x-card>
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
