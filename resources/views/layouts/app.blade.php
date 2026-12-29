@use('App\Support\Angka')
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen flex flex-col text-brand-900 antialiased">
    @php
        $navLinks = [];
        if (auth()->check()) {
            $currentUser = auth()->user();
            if ($currentUser->role === 'admin') {
                $navLinks = [
                    [
                        'label' => 'Dashboard',
                        'short' => 'Beranda',
                        'route' => 'admin.dashboard',
                        'active' => 'admin.dashboard',
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Kelola Mitra',
                        'short' => 'Mitra',
                        'route' => 'admin.mitra.index',
                        'active' => 'admin.mitra.*',
                        'icon' => 'users',
                    ],
                    [
                        'label' => 'Log Aktivitas',
                        'short' => 'Log',
                        'route' => 'admin.logs.index',
                        'active' => 'admin.logs.*',
                        'icon' => 'clipboard',
                    ],
                ];
            } elseif ($currentUser->role === 'pic') {
                $navLinks = [
                    [
                        'label' => 'Dashboard',
                        'short' => 'Beranda',
                        'route' => 'pic.dashboard',
                        'active' => 'pic.dashboard',
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Catat Sisa MBG',
                        'short' => 'Catat',
                        'route' => 'pic.donations.create',
                        'active' => 'pic.donations.create',
                        'icon' => 'plus',
                        'primary' => true,
                    ],
                    [
                        'label' => 'Donasi Saya',
                        'short' => 'Donasi',
                        'route' => 'pic.donations.index',
                        'active' => ['pic.donations.index', 'pic.donations.show'],
                        'icon' => 'box',
                    ],
                ];
            } elseif ($currentUser->role === 'mitra' && $currentUser->is_verified) {
                $navLinks = [
                    [
                        'label' => 'Dashboard',
                        'short' => 'Beranda',
                        'route' => 'mitra.dashboard',
                        'active' => 'mitra.dashboard',
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Donasi Tersedia',
                        'short' => 'Donasi',
                        'route' => 'mitra.donations.index',
                        'active' => 'mitra.donations.index',
                        'icon' => 'box',
                        'badge_key' => 'mitra_available',
                    ],
                    [
                        'label' => 'Riwayat Klaim',
                        'short' => 'Klaim',
                        'route' => 'mitra.claims.index',
                        'active' => 'mitra.claims.index',
                        'icon' => 'clipboard',
                    ],
                ];
            } else {
                $navLinks = [
                    [
                        'label' => 'Status Verifikasi',
                        'short' => 'Status',
                        'route' => 'mitra.pending',
                        'active' => 'mitra.pending',
                        'icon' => 'clock',
                    ],
                ];
            }
        }
        $homeRoute = $navLinks[0]['route'] ?? 'home';
    @endphp

    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-xl focus:bg-solid focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-on-solid">
        Lewati ke konten utama
    </a>

    {{-- Toast notifikasi otomatis hilang setelah beberapa detik --}}
    @if (session('success') || session('error'))
        <div
            id="toast-region"
            aria-live="polite"
            class="fixed top-[max(1rem,env(safe-area-inset-top))] right-4 left-4 md:left-auto md:w-96 z-50 space-y-2 pointer-events-none"
        >
            @if (session('success'))
                <div
                    data-toast
                    role="status"
                    class="relative overflow-hidden pointer-events-auto glass sg-transition flex items-start gap-3 rounded-[var(--radius-card)] border-brand-500/40 p-4"
                >
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1 text-sm text-brand-900">
                        <p class="font-bold text-brand-900">Berhasil</p>
                        <p class="mt-0.5 leading-relaxed font-medium">{{ session('success') }}</p>
                    </div>
                    <button
                        type="button"
                        data-toast-close
                        aria-label="Tutup notifikasi"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-brand-800 hover:bg-brand-50 hover:text-brand-900 cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    <span data-toast-progress class="sg-toast-progress bg-solid" aria-hidden="true"></span>
                </div>
            @endif

            @if (session('error'))
                <div
                    data-toast
                    role="alert"
                    class="relative overflow-hidden pointer-events-auto glass sg-transition flex items-start gap-3 rounded-[var(--radius-card)] border-red-500/45 p-4"
                >
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1 text-sm text-brand-900">
                        <p class="font-bold text-red-900">Perhatian</p>
                        <p class="mt-0.5 leading-relaxed font-medium">{{ session('error') }}</p>
                    </div>
                    <button
                        type="button"
                        data-toast-close
                        aria-label="Tutup notifikasi"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-brand-800 hover:bg-brand-50 hover:text-brand-900 cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    <span data-toast-progress class="sg-toast-progress bg-danger" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    @endif

    @auth
        {{--
            Header: di HP berupa bilah tipis dengan tab bar melayang di bawah layar; di desktop berupa
            panel kaca melayang berisi logo, navigasi, dan akun. Tab bar sengaja berada di dalam
            header tetapi header sendiri tidak memakai blur, view-transition-name, atau filter apa pun (semuanya membuat
            backdrop root dan fixed containing block) supaya tab bar tetap fixed dan blur-nya bekerja di HP.
        --}}
        <header class="sg-header">
            <div class="sg-header-inner">
                <div class="sg-header-bg sg-vt-header glass glass-thin" aria-hidden="true"></div>

                <a href="{{ route($homeRoute) }}" class="sg-header-logo inline-flex min-h-11 min-w-0 items-center rounded-xl" aria-label="{{ config('app.name', 'SisaGuna') }}, ke beranda">
                    <x-brand.logo size="sm" />
                </a>

                <x-liquid-tabbar :items="$navLinks" />

                <div class="sg-header-user flex min-w-0 items-center gap-3">
                    <p class="hidden min-w-0 text-right leading-tight sm:block">
                        <span class="block max-w-[12rem] truncate text-sm font-bold text-brand-900">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs font-semibold text-brand-800">{{ auth()->user()->role_label }}</span>
                    </p>
                    @if (filled(config('asisten.gemini.api_key')))
                    <button type="button" data-asisten-open aria-haspopup="dialog" aria-label="Tanya {{ config('asisten.nama') }}, asisten SisaGuna" title="Tanya {{ config('asisten.nama') }}" class="sg-ompi-btn sg-btn-tactile inline-flex h-11 items-center justify-center gap-2 rounded-full glass-card px-2.5 text-brand-900 cursor-pointer sm:px-3.5">
                        <x-ompi class="h-7 w-7 shrink-0" />
                        <span class="hidden text-sm font-bold sm:inline">Tanya {{ config('asisten.nama') }}</span>
                    </button>
                    @endif
                    <span class="sg-live-dot" data-live-dot title="Terhubung langsung: data diperbarui otomatis" role="img" aria-label="Terhubung langsung"></span>
                    <x-theme-switcher variant="button" />
                </div>
            </div>
        </header>

        {{-- Konten utama --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Halaman yang mengisi section "live" ikut pembaruan langsung: "halaman" = konten diganti saat data berubah, "daftar" = daftar donasi mitra memuat ulang sendiri --}}
            @hasSection('live')
                <div hidden data-live-config data-url="{{ route('live.token') }}" data-token="{{ app(\App\Services\LiveUpdateService::class)->token(auth()->user()) }}" data-mode="@yield('live')"></div>
            @endif
            <main id="konten-utama" tabindex="-1" class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 lg:pt-10 pb-8 min-w-0 focus:outline-none">
                @yield('content')
            </main>
            <p class="sr-only" role="status" aria-live="polite" data-live-announce></p>

            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 pb-28 lg:pb-10">
                <x-site-footer :home-route="$homeRoute" />
            </div>
        </div>

        {{-- Sheet akun: bottom sheet di ponsel, dialog tengah di layar lebar --}}
        <dialog id="sg-account" aria-labelledby="sg-account-title" class="sg-sheet glass glass-thick sg-bottom-sheet">
            <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-brand-900/25 sm:hidden" aria-hidden="true"></div>

            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-900" aria-hidden="true">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <h2 id="sg-account-title" class="truncate text-base font-bold text-brand-900">{{ auth()->user()->name }}</h2>
                        <p class="truncate text-sm font-semibold text-brand-800">{{ auth()->user()->role_label }}</p>
                    </div>
                </div>
                <button type="button" data-dialog-close aria-label="Tutup" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-brand-800 hover:bg-brand-50 cursor-pointer">
                    <x-nav-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-gray-700">Tampilan</p>
                    <x-theme-switcher />
                </div>

                <label class="sg-switch-label w-full justify-between rounded-2xl glass-inset px-4">
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-brand-900">Kaca solid</span>
                        <span class="block text-xs text-gray-700">Matikan transparansi dan animasi latar untuk keterbacaan maksimal.</span>
                    </span>
                    <input type="checkbox" class="sg-switch-input" data-glass-toggle>
                    <span class="sg-switch-track" aria-hidden="true">
                        <span class="sg-switch-knob"><svg class="sg-switch-check" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.8 6.8-6.8a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg></span>
                    </span>
                </label>

                @php
                    $maxMenitBgn = (int) config('foodsafety.max_menit_sejak_matang');
                    $jamMaksBgn = intdiv($maxMenitBgn, 60);
                    $kondisiBgn = implode(', ', (array) config('foodsafety.kondisi_boleh_distribusi'));
                @endphp
                <div class="rounded-2xl border border-brand-200 bg-brand-50/80 p-3 text-xs">
                    <p class="font-bold text-brand-900">Aturan {{ $jamMaksBgn }} jam BGN</p>
                    <p class="mt-1 leading-relaxed text-brand-800">
                        Konsumsi maksimal {{ $jamMaksBgn }} jam (@angka($maxMenitBgn) menit) sejak matang. SisaGuna hanya mendistribusikan yang masih {{ $kondisiBgn }}.
                    </p>
                </div>

                <div data-pwa-install class="hidden">
                    <x-button variant="secondary" type="button" class="w-full">Pasang aplikasi di layar utama</x-button>
                </div>

                <x-button variant="secondary" :href="route('account.password.edit')" class="w-full">
                    Ganti kata sandi
                </x-button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="secondary" type="submit" class="w-full" loading-text="Keluar...">
                        <x-nav-icon name="logout" class="h-4 w-4 shrink-0" />
                        <span>Keluar</span>
                    </x-button>
                </form>
            </div>
        </dialog>

        @if (filled(config('asisten.gemini.api_key')))
            @include('partials.asisten')
        @endif

        {{-- Dialog konfirmasi untuk aksi sensitif --}}
        <dialog
            id="sg-confirm-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="sg-confirm-title"
            aria-describedby="sg-confirm-message"
            class="fixed glass glass-thick rounded-[var(--radius-panel)] p-6 max-w-md w-[calc(100%-2rem)] mx-auto my-auto text-brand-900"
        >
            <h2 id="sg-confirm-title" class="text-base sm:text-lg font-bold text-brand-900">
                Konfirmasi Tindakan
            </h2>
            <p id="sg-confirm-message" class="mt-2 text-sm font-medium text-brand-800 leading-relaxed">
                Apakah Anda yakin ingin melanjutkan tindakan ini?
            </p>
            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button
                    id="sg-confirm-cancel"
                    type="button"
                    class="sg-transition inline-flex items-center justify-center min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-field px-4 py-2 text-sm font-semibold text-brand-900 hover:bg-brand-50 cursor-pointer"
                >
                    Batal
                </button>
                <button
                    id="sg-confirm-accept"
                    type="button"
                    class="sg-transition inline-flex items-center justify-center min-h-[44px] rounded-[var(--radius-control)] bg-danger px-4 py-2 text-sm font-semibold text-white hover:bg-danger-hover cursor-pointer"
                >
                    Ya, Lanjutkan
                </button>
            </div>
        </dialog>

        {{-- Filter SVG untuk refraksi lensa (hanya dipakai di Chromium, lihat kelas sg-refract) --}}
        <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
            <filter id="sg-refract" x="-10%" y="-10%" width="120%" height="120%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.012 0.03" numOctaves="2" seed="4" result="noise" />
                <feDisplacementMap in="SourceGraphic" in2="noise" scale="14" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </svg>
    @else
        {{-- Layout halaman publik (landing & login) --}}
        @yield('guest_header')

        <main id="konten-utama" class="flex-1 min-w-0">
            @yield('content')
        </main>

        @hasSection('guest_footer')
            @yield('guest_footer')
        @else
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 pb-8 pt-6">
                <x-site-footer />
            </div>
        @endif
    @endauth
</body>
</html>
