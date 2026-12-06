@extends('layouts.app')

@section('title', 'Penyaluran Sisa MBG Sekolah')

@section('guest_header')
    <header class="sticky top-0 z-30 glass-strong rounded-none border-x-0 border-t-0">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-brand-700 text-white shadow-xs" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c4.5 2.5 7 6.5 7 11a7 7 0 1 1-14 0c0-4.5 2.5-8.5 7-11Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v9m0-4.5 3-2.5M12 14.5 9 12" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="truncate text-base sm:text-lg font-bold tracking-tight text-brand-900 leading-none">
                        {{ config('app.name', 'SisaGuna') }}
                    </p>
                    <p class="truncate text-[11px] text-gray-600 mt-0.5">
                        Sisa MBG, jadi guna.
                    </p>
                </div>
            </a>

            <nav aria-label="Menu Publik" class="hidden md:flex items-center gap-6 text-sm font-medium text-gray-700">
                <a href="#masalah" class="hover:text-brand-800 sg-transition">Mengapa SisaGuna</a>
                <a href="#cara-kerja" class="hover:text-brand-800 sg-transition">Cara Kerja</a>
                <a href="#keamanan-pangan" class="hover:text-brand-800 sg-transition">Keamanan Pangan</a>
                <a href="#dua-jalur" class="hover:text-brand-800 sg-transition">Dua Jalur</a>
            </nav>

            <div class="shrink-0">
                <x-button variant="primary" :href="route('login')">
                    Masuk
                </x-button>
            </div>
        </div>
    </header>
@endsection

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-cream-200/70">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
            <div class="glass rounded-3xl p-6 sm:p-10 lg:p-12">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-7 space-y-6">
                        <div class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white/95 px-3.5 py-1.5 text-xs font-semibold text-brand-900 shadow-2xs">
                            <span class="h-2 w-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span>Penyaluran Surplus Makan Bergizi Gratis (MBG) Sekolah</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-brand-900 leading-[1.15]">
                            Salurkan surplus ompreng MBG sekolah dengan aman sebelum terbuang.
                        </h1>

                        <p class="text-lg sm:text-xl font-semibold text-brand-800">
                            Sisa MBG, jadi guna.
                        </p>

                        <p class="max-w-xl text-sm sm:text-base text-brand-900/90 leading-relaxed">
                            SisaGuna membantu guru PIC sekolah menyalurkan surplus ompreng MBG kepada mitra panti dan komunitas terdekat yang layak konsumsi, serta mengalihkan makanan tak layak konsumsi ke mitra daur ulang secara cepat dan tercatat.
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <x-button variant="glass-primary" size="lg" :href="route('login')">
                                Masuk ke Aplikasi
                            </x-button>
                            <x-button variant="glass" size="lg" href="#cara-kerja">
                                Pelajari Cara Kerja
                            </x-button>
                        </div>
                    </div>

                    {{-- Ilustrasi SVG Hangat --}}
                    <div class="lg:col-span-5">
                        <div class="rounded-3xl border border-white/80 bg-white/90 p-5 sm:p-7 shadow-[var(--shadow-elevated)]">
                        <svg viewBox="0 0 360 260" class="w-full h-auto" role="img" aria-label="Ilustrasi alur penyaluran surplus ompreng MBG sekolah SisaGuna">
                            <rect x="0" y="0" width="360" height="260" rx="20" fill="#fcfaf5" />
                            <circle cx="290" cy="60" r="46" fill="#dff2e5" />
                            <circle cx="72" cy="205" r="36" fill="#ffe4cc" />

                            {{-- Kartu Sekolah --}}
                            <rect x="28" y="42" width="132" height="84" rx="14" fill="#ffffff" stroke="#bee4cb" stroke-width="2" />
                            <rect x="44" y="58" width="36" height="36" rx="10" fill="#165b3c" />
                            <path d="M54 78h16m-8-8v16" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" />
                            <rect x="90" y="62" width="54" height="8" rx="4" fill="#11472f" />
                            <rect x="90" y="77" width="40" height="6" rx="3" fill="#84a995" />
                            <rect x="44" y="104" width="100" height="8" rx="4" fill="#dff2e5" />

                            {{-- Garis Alur ke Mitra --}}
                            <path d="M164 84c36 0 40 44 64 44" fill="none" stroke="#1f6f4a" stroke-width="3" stroke-dasharray="6 5" stroke-linecap="round" />
                            <circle cx="196" cy="106" r="14" fill="#ea6c1e" />
                            <path d="M196 100v6l4 3" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" />

                            {{-- Kartu Distribusi --}}
                            <rect x="196" y="96" width="136" height="68" rx="14" fill="#ffffff" stroke="#bee4cb" stroke-width="2" />
                            <circle cx="220" cy="130" r="14" fill="#dff2e5" />
                            <path d="m214 130 4 4 8-8" fill="none" stroke="#165b3c" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" />
                            <rect x="242" y="118" width="72" height="8" rx="4" fill="#165b3c" />
                            <rect x="242" y="133" width="52" height="6" rx="3" fill="#6b7280" />

                            {{-- Kartu Daur Ulang --}}
                            <rect x="64" y="158" width="152" height="68" rx="14" fill="#ffffff" stroke="#ffc694" stroke-width="2" />
                            <circle cx="90" cy="192" r="14" fill="#ffe4cc" />
                            <path d="M90 183c4 2 6 5.5 6 9a6 6 0 1 1-12 0c0-3.5 2-7 6-9Z" fill="#d4550d" />
                            <rect x="112" y="180" width="84" height="8" rx="4" fill="#b24207" />
                            <rect x="112" y="195" width="60" height="6" rx="3" fill="#9ca3af" />
                        </svg>

                        <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl bg-cream-100/90 px-4 py-3 text-xs text-brand-900">
                            <span class="font-semibold text-brand-900">Aturan Keamanan BGN</span>
                            <span class="font-medium text-brand-800">Maksimal 4 jam sejak matang</span>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian Masalah --}}
    <section id="masalah" class="py-14 sm:py-16 border-b border-cream-200/70 bg-white/45">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- TODO: Lengkapi bagian ini dengan angka resmi nasional/daerah tentang sisa pangan & implementasi MBG beserta sumber resmi (mis. BGN/BPS/KLHK) apabila telah diverifikasi. --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-accent-700">Latar Belakang</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">
                        Surplus ompreng MBG sekolah punya jendela waktu yang sangat singkat.
                    </h2>
                </div>

                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-card data-reveal padding="p-5" class="bg-cream-50/70">
                        <h3 class="text-base font-bold text-gray-900">Surplus harian di sekolah</h3>
                        <p class="mt-2 text-sm text-gray-700 leading-relaxed">
                            Ketidakhadiran siswa atau perubahan jadwal belajar sering menyisakan ompreng MBG utuh yang seharusnya masih dapat dinikmati penerima manfaat lain.
                        </p>
                    </x-card>

                    <x-card data-reveal padding="p-5" class="bg-cream-50/70">
                        <h3 class="text-base font-bold text-gray-900">Risiko basi bila lambat</h3>
                        <p class="mt-2 text-sm text-gray-700 leading-relaxed">
                            Tanpa penyaluran terstruktur, guru kesulitan mencari penerima dalam hitungan jam, sementara makanan yang terlanjur terbuka tidak lagi aman untuk dikonsumsi.
                        </p>
                    </x-card>
                </div>
            </div>
        </div>
    </section>

    {{-- Cara Kerja 4 Langkah --}}
    <section id="cara-kerja" class="py-14 sm:py-16 border-b border-cream-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Alur Penyaluran</span>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">
                    Empat langkah sederhana dari sekolah ke penerima manfaat
                </h2>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @php
                    $langkah = [
                        [
                            'no' => '01',
                            'judul' => 'PIC Catat Cepat',
                            'desk' => 'Petugas sekolah mencatat menu, jumlah porsi, jam matang di label ompreng, kondisi segel, dan foto dalam hitungan detik.',
                            'icon' => 'edit',
                        ],
                        [
                            'no' => '02',
                            'judul' => 'Sistem Cek Aman',
                            'desk' => 'Gerbang keamanan pangan menghitung batas 4 jam BGN dan menyaring kondisi segel sebelum menentukan jalur yang tepat.',
                            'icon' => 'shield',
                        ],
                        [
                            'no' => '03',
                            'judul' => 'Mitra Terdekat Klaim',
                            'desk' => 'Mitra terverifikasi di sekitar sekolah melihat daftar terurut jarak terdekat lalu mengklaim dan mengonfirmasi serah terima.',
                            'icon' => 'pin',
                        ],
                        [
                            'no' => '04',
                            'judul' => 'Tercatat & Terlapor',
                            'desk' => 'Setiap perubahan status tercatat di log audit dan dirangkum ke dashboard dampak serta siap diekspor ke format CSV.',
                            'icon' => 'chart',
                        ],
                    ];
                @endphp

                @foreach ($langkah as $step)
                    <x-card data-reveal hover padding="p-6" class="flex flex-col">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-100 text-brand-800" aria-hidden="true">
                                @if ($step['icon'] === 'edit')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L8.25 19.04 4 20l.96-4.25 11.902-11.263Z" />
                                    </svg>
                                @elseif ($step['icon'] === 'shield')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6.25V12c0 4.65 3.2 8.75 7.5 9.75 4.3-1 7.5-5.1 7.5-9.75V6.25L12 3Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                                    </svg>
                                @elseif ($step['icon'] === 'pin')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.75 7-11a7 7 0 1 0-14 0c0 5.25 7 11 7 11Z" />
                                        <circle cx="12" cy="10" r="2.5" />
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5h16M7.5 16v-5m4.5 5V7.5m4.5 8.5v-3" />
                                    </svg>
                                @endif
                            </span>
                            <span class="text-xs font-bold tracking-wider text-brand-700 bg-brand-50 px-2.5 py-1 rounded-full">
                                Langkah {{ $step['no'] }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-base font-bold text-gray-900">{{ $step['judul'] }}</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ $step['desk'] }}</p>
                    </x-card>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Gerbang Keamanan Pangan & Dua Jalur --}}
    @php
        $maxMenitBgn = (int) config('foodsafety.max_menit_sejak_matang');
        $jamMaksBgn = intdiv($maxMenitBgn, 60);
    @endphp
    <section id="keamanan-pangan" class="py-14 sm:py-16 bg-white/45">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div data-reveal class="rounded-3xl border border-brand-200 bg-brand-50/70 p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center rounded-full bg-brand-700 px-3 py-1 text-xs font-semibold text-white">
                        Gerbang Keamanan Pangan BGN
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">
                        Batas konsumsi {{ $jamMaksBgn }} jam sejak makanan matang
                    </h2>
                    <p class="mt-2 text-sm sm:text-base text-gray-700 leading-relaxed">
                        Mengacu ketentuan Badan Gizi Nasional (berlaku 10 Agustus 2026), makanan matang hanya boleh dikonsumsi maksimal <strong>{{ $jamMaksBgn }} jam ({{ $maxMenitBgn }} menit)</strong> sejak matang dan ompreng masih <strong>tersegel</strong>. Produk kemasan mengikuti tanggal kedaluwarsa yang masih tersegel.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 shrink-0">
                    <div class="rounded-2xl bg-white border border-brand-200 px-5 py-4 text-center">
                        <p class="text-2xl sm:text-3xl font-bold text-brand-800">{{ $jamMaksBgn }} Jam</p>
                        <p class="text-xs font-medium text-gray-600 mt-1">Batas sejak matang</p>
                    </div>
                    <div class="rounded-2xl bg-white border border-brand-200 px-5 py-4 text-center">
                        <p class="text-2xl sm:text-3xl font-bold text-brand-800">Tersegel</p>
                        <p class="text-xs font-medium text-gray-600 mt-1">Syarat konsumsi</p>
                    </div>
                </div>
            </div>

            <div id="dua-jalur" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-card data-reveal padding="p-6 sm:p-7" class="border-brand-200">
                    <div class="flex items-center gap-3">
                        <x-status-badge status="distribusi" />
                        <span class="text-xs font-medium text-gray-600">Untuk konsumsi manusia</span>
                    </div>
                    <h3 class="mt-4 text-xl font-bold text-gray-900">Jalur Distribusi</h3>
                    <p class="mt-2 text-sm text-gray-700 leading-relaxed">
                        Diperuntukkan bagi ompreng tersegel yang masih berada di bawah batas aman 4 jam atau produk kemasan tersegel sebelum tanggal kedaluwarsa.
                    </p>
                    <ul class="mt-4 space-y-2 text-sm text-gray-700">
                        <li class="flex items-start gap-2">
                            <span class="text-brand-700 font-bold" aria-hidden="true">✓</span>
                            <span>Disalurkan ke panti asuhan, yayasan sosial, dan komunitas terdaftar</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-brand-700 font-bold" aria-hidden="true">✓</span>
                            <span>Kedaluwarsa otomatis apabila melewati batas aman sebelum dijemput</span>
                        </li>
                    </ul>
                </x-card>

                <x-card padding="p-6 sm:p-7" class="border-accent-200 bg-accent-50/35">
                    <div class="flex items-center gap-3">
                        <x-status-badge status="daur_ulang" />
                        <span class="text-xs font-medium text-gray-600">Pengolahan pakan &amp; kompos</span>
                    </div>
                    <h3 class="mt-4 text-xl font-bold text-gray-900">Jalur Daur Ulang</h3>
                    <p class="mt-2 text-sm text-gray-700 leading-relaxed">
                        Makanan yang sudah dibuka/disajikan, melewati batas 4 jam, atau ditolak saat serah terima dialihkan otomatis agar tidak berakhir di tempat sampah.
                    </p>
                    <ul class="mt-4 space-y-2 text-sm text-gray-700">
                        <li class="flex items-start gap-2">
                            <span class="text-accent-700 font-bold" aria-hidden="true">✓</span>
                            <span>Diolah oleh mitra bank kompos dan budidaya maggot</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-accent-700 font-bold" aria-hidden="true">✓</span>
                            <span>Memiliki jendela waktu pengambilan terpisah 24 jam sejak dicatat</span>
                        </li>
                    </ul>
                </x-card>
            </div>
        </div>
    </section>
@endsection

@section('guest_footer')
    <footer class="border-t border-cream-200 bg-cream-100/70">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-base font-bold text-brand-900">{{ config('app.name', 'SisaGuna') }}</p>
                <p class="text-xs text-gray-600 mt-0.5">Sisa MBG, jadi guna. Aplikasi lokal penyaluran surplus pangan sekolah.</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('login') }}" class="font-semibold text-brand-800 hover:underline">Masuk Akun</a>
            </div>
        </div>
    </footer>
@endsection
