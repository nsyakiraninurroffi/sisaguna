@extends('layouts.app')

@section('title', 'Penyaluran Sisa MBG Sekolah')
@section('description', 'SisaGuna membantu sekolah menyalurkan surplus ompreng MBG yang masih aman kepada panti dan komunitas terdekat, dan mengalihkan sisanya ke daur ulang. Sisa MBG, jadi guna.')
@section('seo', '1')

@section('guest_header')
    <x-guest-header :menu="['#masalah' => 'Mengapa SisaGuna', '#cara-kerja' => 'Cara Kerja', '#fitur' => 'Fitur', '#keamanan-pangan' => 'Keamanan Pangan', '#unduh' => 'Unduh', '#faq' => 'FAQ']" />
@endsection

@section('content')
    @php
        $maxMenit = (int) config('foodsafety.max_menit_sejak_matang');
        $jamMaks = intdiv($maxMenit, 60);
        $adaData = (int) ($dampak['total_donasi'] ?? 0) > 0;
    @endphp

    {{-- Hero --}}
    <section class="mx-auto max-w-6xl px-4 pt-8 sm:px-6 sm:pt-12 lg:px-8 lg:pt-16">
        <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <span class="inline-flex items-center gap-2 rounded-full glass-card px-3.5 py-1.5 text-xs font-bold text-brand-900">
                    <span class="h-2 w-2 rounded-full bg-solid" aria-hidden="true"></span>
                    Penyaluran Surplus Makan Bergizi Gratis (MBG) Sekolah
                </span>
                <h1 class="mt-5 text-4xl font-bold leading-[1.1] tracking-tight text-brand-900 sm:text-5xl lg:text-[3.4rem]">
                    Salurkan surplus ompreng MBG sekolah dengan aman sebelum terbuang.
                </h1>
                <p class="mt-4 text-lg font-bold text-brand-800">Sisa MBG, jadi guna.</p>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-gray-700">
                    SisaGuna membantu guru PIC sekolah menyalurkan surplus ompreng MBG kepada mitra panti dan komunitas terdekat yang layak konsumsi, serta mengalihkan makanan tak layak konsumsi ke mitra daur ulang secara cepat dan tercatat.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <x-button size="lg" :href="route('login')">Masuk ke Aplikasi</x-button>
                    <x-button size="lg" variant="secondary" href="#cara-kerja">Pelajari Cara Kerja</x-button>
                </div>
            </div>

            {{-- Ilustrasi: tiga kartu kaca bertumpuk (dekoratif) --}}
            <div class="relative mx-auto w-full max-w-md lg:col-span-5" aria-hidden="true">
                <div class="glass rounded-[var(--radius-panel)] p-4 sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-xs font-bold text-brand-800">
                            <x-nav-icon name="box" class="h-4 w-4" /> Contoh tampilan
                        </span>
                        <span class="rounded-full bg-solid px-2.5 py-0.5 text-[11px] font-bold text-on-solid">Distribusi</span>
                    </div>
                    <p class="mt-3 text-base font-bold text-brand-900">Nasi ayam dan tumis buncis</p>
                    <p class="text-xs text-gray-700">Ompreng tersegel &middot; jarak terdekat lebih dulu</p>
                    <div class="mt-4 rounded-2xl glass-inset p-3">
                        <div class="flex items-center justify-between text-xs font-bold text-brand-900">
                            <span>Sisa waktu aman</span><span>2 jam 10 menit</span>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-cream-200">
                            <div class="h-full w-3/5 rounded-full bg-solid"></div>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl glass-inset p-3 text-center">
                            <x-nav-icon name="plus" class="mx-auto h-5 w-5 text-brand-700" />
                            <p class="mt-1 text-xs font-bold text-brand-900">Klaim</p>
                        </div>
                        <div class="rounded-2xl glass-inset p-3 text-center">
                            <x-nav-icon name="clipboard" class="mx-auto h-5 w-5 text-accent-700" />
                            <p class="mt-1 text-xs font-bold text-brand-900">Tercatat</p>
                        </div>
                    </div>
                </div>
                <div class="glass absolute -bottom-6 -left-3 hidden rounded-full px-4 py-2.5 text-xs font-bold text-brand-900 sm:inline-flex sm:items-center sm:gap-2">
                    <span class="h-2 w-2 rounded-full bg-accent-500"></span> Aturan {{ $jamMaks }} jam BGN
                </div>
            </div>
        </div>

        {{-- Angka dampak dari data sistem --}}
        @if ($adaData)
            <dl class="mt-12 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @foreach ([
                    ['Porsi tersalurkan', $dampak['total_porsi_tersalurkan'], 'porsi'],
                    ['Porsi didaur ulang', $dampak['total_porsi_didaur_ulang'], 'porsi'],
                    ['Donasi tercatat', $dampak['total_donasi'], 'donasi'],
                    ['Tingkat penyelamatan', null, '%'],
                ] as [$label, $nilai, $satuan])
                    <div class="glass-card rounded-[var(--radius-card)] p-4 sm:p-5">
                        <dt class="text-xs font-bold uppercase tracking-wide text-gray-700">{{ $label }}</dt>
                        <dd class="mt-1.5 text-2xl font-bold text-brand-900 sm:text-3xl">
                            @if ($nilai === null)
                                {{ \App\Support\Angka::format((float) $dampak["tingkat_penyelamatan"], 1) }}%
                            @else
                                @angka($nilai) <span class="text-sm font-semibold text-gray-700">{{ $satuan }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-3 text-xs text-gray-700">Angka diambil langsung dari data sistem. Pada demo lokal, datanya berasal dari data contoh.</p>
        @endif
    </section>

    {{-- Masalah --}}
    <section id="masalah" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <span class="text-xs font-bold uppercase tracking-wider text-accent-700">Latar Belakang</span>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">
                    Surplus ompreng MBG sekolah punya jendela waktu yang sangat singkat.
                </h2>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-7">
                <x-card padding="p-5">
                    <h3 class="text-base font-bold text-brand-900">Surplus harian di sekolah</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-700">Ketidakhadiran siswa atau perubahan jadwal belajar sering menyisakan ompreng MBG utuh yang seharusnya masih dapat dinikmati penerima manfaat lain.</p>
                </x-card>
                <x-card padding="p-5">
                    <h3 class="text-base font-bold text-brand-900">Risiko basi bila lambat</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-700">Tanpa penyaluran terstruktur, guru kesulitan mencari penerima dalam hitungan jam, sementara makanan yang terlanjur terbuka tidak lagi aman untuk dikonsumsi.</p>
                </x-card>
            </div>
        </div>
    </section>

    {{-- Cara kerja: 3 langkah --}}
    <section id="cara-kerja" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Alur Penyaluran</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Tiga langkah dari sekolah ke penerima manfaat</h2>
        </div>
        <ol class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ([
                ['01', 'PIC mencatat cepat', 'Petugas sekolah mencatat menu, jumlah porsi, jam matang pada label ompreng, kondisi segel, dan foto dalam hitungan detik.', 'plus'],
                ['02', 'Sistem memeriksa keamanan', 'Gerbang keamanan pangan menghitung batas '.$jamMaks.' jam BGN dan menyaring kondisi segel, lalu menentukan jalur distribusi atau daur ulang.', 'box'],
                ['03', 'Mitra klaim dan serah terima', 'Mitra terverifikasi melihat daftar terurut jarak, mengklaim, lalu mengonfirmasi serah terima. Semua perubahan tercatat di log.', 'clipboard'],
            ] as [$no, $judul, $isi, $ikon])
                <li>
                    <x-card hover padding="p-6" class="h-full">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-100 text-brand-800">
                                <x-nav-icon :name="$ikon" class="h-5 w-5" />
                            </span>
                            <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold tracking-wider text-brand-700">Langkah {{ $no }}</span>
                        </div>
                        <h3 class="mt-4 text-base font-bold text-brand-900">{{ $judul }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-700">{{ $isi }}</p>
                    </x-card>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Fitur --}}
    <section id="fitur" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Fitur Utama</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Dibuat supaya aman, cepat, dan bisa dipertanggungjawabkan</h2>
        </div>
        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Gerbang keamanan pangan', 'Hanya ompreng tersegel dan belum melewati batas '.$jamMaks.' jam sejak matang yang masuk jalur distribusi.'],
                ['Urut jarak terdekat', 'Mitra melihat donasi dari sekolah terdekat lebih dulu, lengkap dengan perkiraan waktu tempuh.'],
                ['Klaim tanpa bentrok', 'Satu donasi hanya bisa diklaim satu mitra. Proses klaim dikunci agar tidak ada klaim ganda.'],
                ['Pengalihan otomatis', 'Bila mitra menolak saat serah terima, donasi dialihkan ke mitra lain atau ke jalur daur ulang.'],
                ['Foto privat', 'Foto ompreng disimpan di penyimpanan privat dan hanya dapat dibuka pihak yang berhak.'],
                ['Log audit dan laporan', 'Setiap perubahan status tercatat, dan dampaknya dapat diekspor ke CSV oleh admin.'],
            ] as [$judul, $isi])
                <x-card padding="p-5">
                    <h3 class="text-base font-bold text-brand-900">{{ $judul }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-700">{{ $isi }}</p>
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- Peran --}}
    <section id="peran" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-accent-700">Siapa yang Memakai</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Tiga peran, satu alur yang sama</h2>
        </div>
        <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ([
                ['PIC Sekolah', 'Mencatat surplus ompreng MBG, melihat jalur yang ditentukan sistem, dan memantau status penyaluran.'],
                ['Mitra', 'Panti, komunitas, atau mitra daur ulang terverifikasi yang mengklaim donasi dan mengonfirmasi serah terima.'],
                ['Admin', 'Memverifikasi mitra, memantau dashboard dampak, membaca log aktivitas, dan mengekspor laporan.'],
            ] as [$peran, $isi])
                <x-card padding="p-6">
                    <h3 class="text-lg font-bold text-brand-900">{{ $peran }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-700">{{ $isi }}</p>
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- Gerbang keamanan pangan dan dua jalur --}}
    <section id="keamanan-pangan" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="glass-card rounded-[var(--radius-panel)] p-6 sm:p-10">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Keamanan Pangan</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Gerbang Keamanan Pangan BGN</h2>
            <p class="mt-3 max-w-3xl text-sm leading-relaxed text-gray-700">
                Konsumsi makanan MBG dibatasi maksimal {{ $jamMaks }} jam sejak matang. Karena itu SisaGuna menghitung batas waktu dari jam matang pada label ompreng, bukan dari jam pencatatan, dan hanya mendistribusikan makanan yang masih tersegel.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2" id="dua-jalur">
                <div class="rounded-[var(--radius-card)] border border-brand-200 bg-brand-50/70 p-5">
                    <h3 class="text-lg font-bold text-brand-900">Jalur Distribusi</h3>
                    <p class="mt-2 text-sm leading-relaxed text-brand-800">Ompreng tersegel, belum melewati batas {{ $jamMaks }} jam sejak matang. Disalurkan ke panti atau komunitas terdekat untuk dikonsumsi.</p>
                </div>
                <div class="rounded-[var(--radius-card)] border border-accent-200 bg-accent-50/70 p-5">
                    <h3 class="text-lg font-bold text-brand-900">Jalur Daur Ulang</h3>
                    <p class="mt-2 text-sm leading-relaxed text-accent-800">Kondisi tidak tersegel atau sudah lewat batas waktu. Tidak untuk dikonsumsi, dialihkan ke mitra pakan atau kompos.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Unduh --}}
    <section id="unduh" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <div class="glass rounded-[var(--radius-panel)] p-6 sm:p-10">
            <div class="max-w-2xl">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Unduh</span>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Bawa SisaGuna di ponsel</h2>
                <p class="mt-2 text-sm leading-relaxed text-gray-700">Pilih cara yang tersedia. Tautan yang belum aktif ditandai "Segera hadir".</p>
            </div>
            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ([
                    ['android_apk', 'Android (APK)', 'Unduh APK'],
                    ['play_store', 'Google Play', 'Buka di Play Store'],
                    ['ios', 'iPhone (iOS)', 'Buka di App Store'],
                ] as [$kunci, $judul, $aksi])
                    @php $tautan = $unduhan[$kunci] ?? null; @endphp
                    <div class="flex flex-col justify-between gap-4 rounded-[var(--radius-card)] glass-inset p-4">
                        <div>
                            <p class="text-sm font-bold text-brand-900">{{ $judul }}</p>
                            <p class="mt-1 text-xs text-gray-700">{{ $tautan ? 'Tersedia' : 'Segera hadir' }}</p>
                        </div>
                        @if ($tautan)
                            <x-button :href="$tautan" target="_blank" rel="noopener noreferrer">{{ $aksi }}</x-button>
                        @else
                            <span class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--radius-control)] border border-dashed border-cream-300 px-4 text-sm font-semibold text-gray-600" aria-disabled="true">Segera hadir</span>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Pasang sebagai aplikasi web (PWA) --}}
            <div class="mt-4 rounded-[var(--radius-card)] glass-inset p-4">
                <p class="text-sm font-bold text-brand-900">Pasang langsung dari peramban</p>
                <p class="mt-1 text-xs leading-relaxed text-gray-700">
                    Tanpa unduhan. SisaGuna bisa dipasang ke layar utama dan dibuka seperti aplikasi biasa.
                </p>
                <div data-pwa-install class="mt-3 hidden">
                    <x-button type="button">Pasang aplikasi</x-button>
                </div>
                <p data-pwa-installed class="mt-3 hidden text-sm font-semibold text-brand-800">SisaGuna sudah terpasang di perangkat ini.</p>
                <p data-pwa-ios-guide class="mt-3 hidden rounded-xl bg-brand-50/80 p-3 text-xs leading-relaxed text-brand-900">
                    Di iPhone: buka lewat Safari, ketuk tombol Bagikan, lalu pilih "Tambah ke Layar Utama".
                </p>
                <p class="mt-3 text-xs leading-relaxed text-gray-700">
                    Di Android: buka menu peramban lalu pilih "Pasang aplikasi" atau "Tambahkan ke layar utama".
                </p>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="mx-auto max-w-3xl scroll-mt-24 px-4 pt-20 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Pertanyaan yang sering diajukan</h2>
        <div class="mt-6 space-y-3">
            @foreach ([
                ['Makanan apa saja yang boleh didistribusikan?', 'Ompreng atau kemasan yang masih tersegel dan belum melewati batas '.$jamMaks.' jam sejak matang. Selain itu masuk jalur daur ulang.'],
                ['Dari mana batas waktu dihitung?', 'Dari jam matang yang tertera pada label ompreng, bukan dari saat PIC mencatat.'],
                ['Bagaimana jika mitra menolak saat serah terima?', 'Donasi otomatis ditawarkan ke mitra lain yang terjangkau. Jika tidak ada atau waktunya habis, donasi dialihkan ke daur ulang atau ditandai kedaluwarsa.'],
                ['Siapa yang boleh mengklaim donasi?', 'Hanya mitra yang sudah diverifikasi admin. Mitra baru menunggu persetujuan lebih dulu.'],
                ['Apakah foto dan data saya aman?', 'Foto disimpan di penyimpanan privat dan akses setiap halaman dibatasi sesuai peran.'],
            ] as [$tanya, $jawab])
                <details class="group glass-card rounded-[var(--radius-card)] px-5 py-1">
                    <summary class="flex min-h-[52px] cursor-pointer list-none items-center justify-between gap-3 text-sm font-bold text-brand-900">
                        {{ $tanya }}
                        <span class="text-brand-700 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="pb-4 text-sm leading-relaxed text-gray-700">{{ $jawab }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <div class="h-4"></div>
@endsection
