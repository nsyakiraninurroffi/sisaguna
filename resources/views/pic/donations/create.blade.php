@extends('layouts.app')

@section('title', 'Catat Sisa MBG')

@section('content')
    @php
        $selectedItemType = old('item_type', 'makanan_matang');
        $selectedKondisi = old('food_condition', 'tersegel');
    @endphp

    <div class="mx-auto w-full max-w-2xl">
        <x-page-header
            title="Catat Sisa MBG"
            subtitle="Catat surplus ompreng MBG atau kemasan sekolah untuk menentukan jalur distribusi atau daur ulang secara otomatis."
            :breadcrumbs="[
                ['label' => 'Dashboard', 'url' => route('pic.dashboard')],
                ['label' => 'Daftar Donasi', 'url' => route('pic.donations.index')],
            ]"
        />

        <x-card padding="p-5 sm:p-8">
            @if ($errors->any())
                <x-alert type="error" title="Periksa kembali isian formulir Anda:" class="mb-6">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form
                id="pic-donation-form"
                method="POST"
                action="{{ route('pic.donations.store') }}"
                enctype="multipart/form-data"
                data-max-menit="{{ $maxMenitSejakMatang }}"
                data-kondisi-distribusi='@json($kondisiBolehDistribusi)'
                class="space-y-6"
            >
                @csrf

                {{-- 1. Pilih Jenis Makanan (Kartu Besar dengan Ikon) --}}
                <div>
                    <span class="block text-sm font-bold text-gray-900">
                        1. Jenis Makanan <span class="text-red-700" aria-hidden="true">*</span>
                    </span>
                    <div class="mt-2.5 grid grid-cols-2 gap-3">
                        <label class="sg-transition flex flex-col items-center justify-center gap-2 min-h-[92px] rounded-2xl border border-cream-300 bg-cream-50/60 p-3.5 text-center cursor-pointer hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700/15">
                            <input
                                type="radio"
                                name="item_type"
                                value="makanan_matang"
                                @checked($selectedItemType === 'makanan_matang')
                                required
                                class="sr-only"
                            >
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white border border-cream-200 text-brand-700" aria-hidden="true">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 13h16a8 8 0 0 1-16 0Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 9c0-1.5 1-2.5 1-4M12 9c0-1.5 1-2.5 1-4M15.5 9c0-1.5 1-2.5 1-4" />
                                </svg>
                            </span>
                            <span class="text-sm font-bold text-gray-900">Makanan Matang</span>
                        </label>

                        <label class="sg-transition flex flex-col items-center justify-center gap-2 min-h-[92px] rounded-2xl border border-cream-300 bg-cream-50/60 p-3.5 text-center cursor-pointer hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700/15">
                            <input
                                type="radio"
                                name="item_type"
                                value="kemasan"
                                @checked($selectedItemType === 'kemasan')
                                required
                                class="sr-only"
                            >
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white border border-cream-200 text-accent-700" aria-hidden="true">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 7.5h9v12h-9v-12Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 7.5 9.5 4h5l2 3.5M10 12h4" />
                                </svg>
                            </span>
                            <span class="text-sm font-bold text-gray-900">Kemasan</span>
                        </label>
                    </div>
                    @error('item_type')
                        <p role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 2. Nama Menu & Stepper Porsi --}}
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                    <div class="sm:col-span-7">
                        <x-input
                            name="menu_name"
                            label="2. Nama Menu"
                            :required="true"
                            autofocus
                            placeholder="Contoh: Nasi Ayam Goreng & Sayur"
                        />
                    </div>

                    <div class="sm:col-span-5">
                        <label for="portions" class="block text-sm font-semibold text-gray-800">
                            Jumlah Porsi <span class="text-red-700" aria-hidden="true">*</span>
                        </label>
                        <div class="mt-1.5 flex items-center gap-2">
                            <button
                                type="button"
                                data-portion-step="-5"
                                aria-label="Kurangi 5 porsi"
                                class="sg-transition inline-flex h-[46px] w-12 shrink-0 items-center justify-center rounded-[var(--radius-control)] border border-cream-300 bg-cream-50 text-base font-bold text-gray-800 hover:bg-brand-50 hover:border-brand-600 cursor-pointer"
                            >
                                -5
                            </button>
                            <input
                                id="portions"
                                name="portions"
                                type="number"
                                inputmode="numeric"
                                min="1"
                                max="1000"
                                required
                                value="{{ old('portions', 20) }}"
                                @if ($errors->has('portions')) aria-invalid="true" aria-describedby="portions-error" @endif
                                class="block w-full min-h-[46px] rounded-[var(--radius-control)] border {{ $errors->has('portions') ? 'border-red-600' : 'border-cream-300' }} bg-white/92 px-3 py-2 text-center text-base font-bold text-brand-900 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20"
                            >
                            <button
                                type="button"
                                data-portion-step="5"
                                aria-label="Tambah 5 porsi"
                                class="sg-transition inline-flex h-[46px] w-12 shrink-0 items-center justify-center rounded-[var(--radius-control)] border border-cream-300 bg-cream-50 text-base font-bold text-gray-800 hover:bg-brand-50 hover:border-brand-600 cursor-pointer"
                            >
                                +5
                            </button>
                        </div>
                        @error('portions')
                            <p id="portions-error" role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 3. Jam Matang + Tombol Cepat / Tanggal Kedaluwarsa --}}
                <div id="cooked-at-field" class="{{ $selectedItemType === 'kemasan' ? 'hidden' : '' }} space-y-2.5">
                    <x-input
                        name="cooked_at"
                        label="Jam Matang (lihat label ompreng)"
                        type="datetime-local"
                        :value="now()->format('Y-m-d\TH:i')"
                        :required="$selectedItemType === 'makanan_matang'"
                        :disabled="$selectedItemType === 'kemasan'"
                        class="text-base font-semibold"
                        :hint="'Aturan BGN: batas aman konsumsi maksimal ' . intdiv($maxMenitSejakMatang, 60) . ' jam (' . $maxMenitSejakMatang . ' menit) sejak matang.'"
                    />

                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                        <span class="text-xs font-semibold text-gray-600">Pilih cepat:</span>
                        <button
                            type="button"
                            data-hours-ago="1"
                            class="sg-transition min-h-[44px] rounded-full border border-cream-300 bg-cream-50 px-3.5 py-1.5 text-xs font-semibold text-gray-800 hover:border-brand-600 hover:bg-brand-50 cursor-pointer"
                        >
                            1 jam lalu
                        </button>
                        <button
                            type="button"
                            data-hours-ago="2"
                            class="sg-transition min-h-[44px] rounded-full border border-cream-300 bg-cream-50 px-3.5 py-1.5 text-xs font-semibold text-gray-800 hover:border-brand-600 hover:bg-brand-50 cursor-pointer"
                        >
                            2 jam lalu
                        </button>
                        <button
                            type="button"
                            data-hours-ago="3"
                            class="sg-transition min-h-[44px] rounded-full border border-cream-300 bg-cream-50 px-3.5 py-1.5 text-xs font-semibold text-gray-800 hover:border-brand-600 hover:bg-brand-50 cursor-pointer"
                        >
                            3 jam lalu
                        </button>
                    </div>
                </div>

                <div id="expiry-date-field" class="{{ $selectedItemType === 'kemasan' ? '' : 'hidden' }}">
                    <x-input
                        name="expiry_date"
                        label="Tanggal Kedaluwarsa"
                        type="date"
                        :value="now()->toDateString()"
                        :required="$selectedItemType === 'kemasan'"
                        :disabled="$selectedItemType !== 'kemasan'"
                        class="text-base font-semibold"
                        hint="Batas aman berlaku hingga akhir hari (23:59 WIB) pada tanggal kedaluwarsa kemasan."
                    />
                </div>

                {{-- 4. Kondisi Ompreng (Kartu Pilihan Besar) --}}
                <div>
                    <span class="block text-sm font-bold text-gray-900">
                        4. Kondisi Ompreng <span class="text-red-700" aria-hidden="true">*</span>
                    </span>
                    <p class="mt-1 text-xs text-gray-600 leading-relaxed">
                        Hanya ompreng yang <strong>belum dibuka</strong> dan <strong>belum melewati batas waktu aman</strong> yang dapat didistribusikan untuk konsumsi. Kondisi selain itu dialihkan ke jalur <strong>daur ulang</strong>.
                    </p>
                    <div class="mt-2.5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @php
                            $kondisiList = [
                                'tersegel' => ['label' => 'Tersegel', 'ket' => 'Belum dibuka · layak distribusi', 'tone' => 'brand'],
                                'dibuka' => ['label' => 'Dibuka', 'ket' => 'Segel terbuka · daur ulang', 'tone' => 'accent'],
                                'disajikan' => ['label' => 'Disajikan', 'ket' => 'Sudah di meja · daur ulang', 'tone' => 'accent'],
                            ];
                        @endphp

                        @foreach ($kondisiList as $kode => $info)
                            <label class="sg-transition flex items-center sm:flex-col sm:items-start gap-3 sm:gap-1.5 min-h-[56px] rounded-2xl border border-cream-300 bg-cream-50/60 p-3.5 cursor-pointer hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700/15">
                                <input
                                    type="radio"
                                    name="food_condition"
                                    value="{{ $kode }}"
                                    @checked($selectedKondisi === $kode)
                                    required
                                    class="h-4 w-4 text-brand-700 focus:ring-brand-700 shrink-0"
                                >
                                <div>
                                    <span class="block text-sm font-bold text-gray-900">{{ $info['label'] }}</span>
                                    <span class="block text-xs text-gray-600">{{ $info['ket'] }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('food_condition')
                        <p role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Ringkasan Jalur LIVE (simulasi client-side, penentu akhir tetap di server) --}}
                <div
                    id="live-route-preview"
                    role="status"
                    aria-live="polite"
                    class="sg-crossfade-panel rounded-2xl border border-brand-200 bg-brand-50 p-4 sm:p-5 space-y-2"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span id="live-route-badge" class="inline-flex items-center rounded-full bg-brand-700 px-3 py-1 text-xs font-bold text-white">
                            Perkiraan Jalur: Distribusi
                        </span>
                        <span class="text-[11px] font-medium text-gray-600">
                            Pratinjau langsung (server penentu akhir)
                        </span>
                    </div>
                    <p id="live-route-title" class="text-sm font-bold text-gray-900">
                        Layak disalurkan untuk konsumsi mitra/panti
                    </p>
                    <p id="live-route-reason" class="text-xs text-gray-700 leading-relaxed">
                        Ompreng masih tersegel dan belum melewati batas 4 jam sejak matang.
                    </p>
                    <p id="live-route-deadline" class="text-xs font-semibold text-brand-900"></p>
                </div>

                {{-- 5. Pernyataan Keamanan Pangan --}}
                <div id="declaration-box" class="sg-transition rounded-2xl border border-brand-200 bg-cream-50 p-4">
                    <label for="declaration_confirmed" class="flex items-start gap-3 cursor-pointer">
                        <input
                            id="declaration_confirmed"
                            name="declaration_confirmed"
                            type="checkbox"
                            value="1"
                            @checked(old('declaration_confirmed'))
                            class="mt-0.5 h-5 w-5 shrink-0 rounded border-cream-300 text-brand-700 focus:ring-brand-700"
                        >
                        <span class="text-sm text-gray-800">
                            <span class="font-semibold">
                                Makanan disimpan tertutup, suhu ruang, dan belum melewati batas waktu.
                            </span>
                            <span id="declaration-requirement-note" class="mt-1 block text-xs text-gray-600">
                                Wajib dicentang hanya jika donasi masuk jalur distribusi (tersegel dan belum melewati batas aman).
                            </span>
                        </span>
                    </label>
                    @error('declaration_confirmed')
                        <p role="alert" class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 6. Foto Makanan (Area Tap dengan Pratinjau) --}}
                <div>
                    <span class="block text-sm font-semibold text-gray-800">
                        Foto Makanan <span class="font-normal text-gray-500">(Opsional)</span>
                    </span>

                    <div class="mt-1.5 rounded-2xl border-2 border-dashed {{ $errors->has('photo') ? 'border-red-500 bg-red-50/40' : 'border-cream-300 bg-cream-50/60' }} p-4 focus-within:border-brand-700 focus-within:ring-2 focus-within:ring-brand-700/20">
                        <input
                            id="photo"
                            name="photo"
                            type="file"
                            accept="image/jpeg,image/png"
                            class="sr-only"
                        >

                        <label
                            for="photo"
                            id="photo-empty-prompt"
                            class="flex flex-col items-center justify-center gap-2 min-h-[112px] text-center cursor-pointer"
                        >
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white border border-cream-200 text-brand-700 shadow-2xs" aria-hidden="true">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                    <circle cx="12" cy="13.5" r="3.25" />
                                </svg>
                            </span>
                            <span class="text-sm font-semibold text-brand-800">Ketuk untuk ambil atau pilih foto ompreng</span>
                            <span class="text-xs text-gray-600">Format JPG, JPEG, atau PNG (maksimal 2 MB)</span>
                        </label>

                        <div id="photo-preview-wrap" class="hidden space-y-3">
                            <div class="aspect-video w-full overflow-hidden rounded-xl border border-cream-200 bg-white">
                                <img
                                    id="photo-preview-img"
                                    alt="Pratinjau foto makanan yang dipilih"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="photo-file-name" class="truncate text-xs font-medium text-gray-700"></span>
                                <div class="flex items-center gap-2">
                                    <label for="photo" class="inline-flex items-center min-h-[44px] rounded-xl border border-cream-300 bg-white px-3 text-xs font-semibold text-brand-800 hover:bg-brand-50 cursor-pointer">
                                        Ganti Foto
                                    </label>
                                    <button
                                        id="photo-clear-btn"
                                        type="button"
                                        class="inline-flex items-center min-h-[44px] rounded-xl border border-red-200 bg-white px-3 text-xs font-semibold text-red-700 hover:bg-red-50 cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    @error('photo')
                        <p role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 7. Catatan Tambahan --}}
                <x-input
                    name="notes"
                    label="Catatan Pengambilan"
                    type="textarea"
                    :optional="true"
                    rows="2"
                    placeholder="Contoh: Ambil di pos satpam dekat gerbang utama"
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
@endsection
