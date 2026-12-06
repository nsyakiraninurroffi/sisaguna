@extends('layouts.app')

@section('title', 'Galeri Komponen Liquid Glass')

@section('content')
    <div class="space-y-8">
        <x-page-header
            title="Galeri Komponen Liquid Glass"
            subtitle="Halaman pratinjau internal (hanya APP_ENV=local, tersembunyi dari navigasi) untuk memverifikasi seluruh varian card, button, dan toggle switch di atas latar gradasi mesh."
        />

        {{-- 1. Glass Card --}}
        <section aria-labelledby="galeri-card" class="space-y-4">
            <h2 id="galeri-card" class="text-lg font-bold text-brand-900">
                1. Glass Card (`x-card`)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <x-card variant="glass" padding="p-6">
                    <span class="inline-flex items-center rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-bold text-brand-900">
                        variant="glass"
                    </span>
                    <h3 class="mt-3 text-base font-bold text-brand-900">Kartu Kaca Standar</h3>
                    <p class="mt-1.5 text-sm font-medium text-brand-800 leading-relaxed">
                        Menggunakan latar transparan `--glass-bg`, radius 24px, inset highlight tepi, serta kilau diagonal 135 derajat di belakang teks hijau tua solid.
                    </p>
                </x-card>

                <x-card variant="glass-strong" padding="p-6">
                    <span class="inline-flex items-center rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-bold text-brand-900">
                        variant="glass-strong"
                    </span>
                    <h3 class="mt-3 text-base font-bold text-brand-900">Kartu Kaca Lebih Padat</h3>
                    <p class="mt-1.5 text-sm font-medium text-brand-800 leading-relaxed">
                        Menggunakan `--glass-bg-strong` (~82% putih alfa) untuk permukaan dengan informasi padat yang tetap menjaga keterbacaan WCAG AA.
                    </p>
                </x-card>

                <x-card variant="glass" :interactive="true" padding="p-6">
                    <span class="inline-flex items-center rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-bold text-accent-800">
                        interactive="true"
                    </span>
                    <h3 class="mt-3 text-base font-bold text-brand-900">Kartu Interaktif (Arahkan Kursor)</h3>
                    <p class="mt-1.5 text-sm font-medium text-brand-800 leading-relaxed">
                        Saat hover naik 2px dengan kilau tepi menguat; saat ditekan menyusut ke scale 0.985 dengan transisi 200ms `ease-out`.
                    </p>
                </x-card>
            </div>
        </section>

        {{-- 2. Glass Button --}}
        <section aria-labelledby="galeri-button" class="space-y-4">
            <h2 id="galeri-button" class="text-lg font-bold text-brand-900">
                2. Glass Button (`x-button`)
            </h2>

            <x-card padding="p-6" class="space-y-6">
                <div class="space-y-2.5">
                    <h3 class="text-sm font-bold text-brand-900 uppercase tracking-wide">
                        Varian `glass` (Aksi Sekunder)
                    </h3>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button variant="glass" type="button">
                            Default Glass
                        </x-button>
                        <x-button variant="glass" href="#galeri-button">
                            Link Glass
                        </x-button>
                        <x-button variant="glass" type="button" confirm="Contoh dialog konfirmasi kaca dari glass button.">
                            Uji Konfirmasi
                        </x-button>
                        <x-button variant="glass" type="button" disabled aria-disabled="true">
                            Disabled
                        </x-button>
                        <x-button variant="glass" type="button" disabled aria-busy="true">
                            Memproses...
                        </x-button>
                    </div>
                </div>

                <div class="space-y-2.5 border-t border-cream-200 pt-5">
                    <h3 class="text-sm font-bold text-brand-900 uppercase tracking-wide">
                        Varian `glass-primary` (Aksi Utama)
                    </h3>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button variant="glass-primary" type="button">
                            Klaim Donasi
                        </x-button>
                        <x-button variant="glass-primary" size="lg" type="button">
                            Catat sisa MBG
                        </x-button>
                        <x-button variant="glass-primary" type="button" disabled aria-disabled="true">
                            Disabled Primary
                        </x-button>
                        <x-button variant="glass-primary" type="button" disabled aria-busy="true">
                            Memproses...
                        </x-button>
                    </div>
                </div>
            </x-card>
        </section>

        {{-- 3. Glass Toggle Switch --}}
        <section aria-labelledby="galeri-toggle" class="space-y-4">
            <h2 id="galeri-toggle" class="text-lg font-bold text-brand-900">
                3. Glass Toggle Switch (`x-glass-toggle`)
            </h2>

            <x-card padding="p-6" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="rounded-2xl border border-cream-200 bg-cream-50/75 p-4">
                    <x-glass-toggle
                        id="galeri-toggle-on"
                        name="galeri_on"
                        label="Toggle Aktif (On)"
                        description="Knob di kanan dengan ikon centang dan label Aktif."
                        :checked="true"
                    />
                </div>

                <div class="rounded-2xl border border-cream-200 bg-cream-50/75 p-4">
                    <x-glass-toggle
                        id="galeri-toggle-off"
                        name="galeri_off"
                        label="Toggle Nonaktif (Off)"
                        description="Klik atau tekan spasi/tab untuk uji efek regangan spring dan fokus."
                        :checked="false"
                    />
                </div>

                <div class="rounded-2xl border border-cream-200 bg-cream-50/75 p-4">
                    <x-glass-toggle
                        id="galeri-toggle-disabled-on"
                        name="galeri_disabled_on"
                        label="Disabled (Aktif)"
                        description="Opasitas 55% dan kursor not-allowed."
                        :checked="true"
                        :disabled="true"
                    />
                </div>

                <div class="rounded-2xl border border-cream-200 bg-cream-50/75 p-4">
                    <x-glass-toggle
                        id="galeri-toggle-disabled-off"
                        name="galeri_disabled_off"
                        label="Disabled (Nonaktif)"
                        description="Gunakan tombol Tab pada keyboard untuk memeriksa ring fokus 3px."
                        :checked="false"
                        :disabled="true"
                    />
                </div>
            </x-card>
        </section>
    </div>
@endsection
