@use('App\Support\Angka')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', config('app.name', 'SisaGuna')) - {{ config('app.name', 'SisaGuna') }}</title>
    <style>
        @supports (view-transition-name: none) {
            @view-transition {
                navigation: auto;
            }
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
    @endphp

    {{-- Toast notifikasi otomatis hilang setelah beberapa detik --}}
    @if (session('success') || session('error'))
        <div
            id="toast-region"
            aria-live="polite"
            class="fixed top-4 right-4 left-4 md:left-auto md:w-96 z-50 space-y-2 pointer-events-none"
        >
            @if (session('success'))
                <div
                    data-toast
                    role="status"
                    class="relative overflow-hidden pointer-events-auto glass sg-transition flex items-start gap-3 rounded-2xl border-brand-500/40 p-4"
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
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-brand-800 hover:bg-white/60 hover:text-brand-900 cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    <span data-toast-progress class="sg-toast-progress bg-brand-700" aria-hidden="true"></span>
                </div>
            @endif

            @if (session('error'))
                <div
                    data-toast
                    role="alert"
                    class="relative overflow-hidden pointer-events-auto glass sg-transition flex items-start gap-3 rounded-2xl border-red-500/45 p-4"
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
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-brand-800 hover:bg-white/60 hover:text-brand-900 cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                    <span data-toast-progress class="sg-toast-progress bg-red-700" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    @endif

    @auth
        {{-- Desktop Sidebar Kiri --}}
        <aside id="desktop-sidebar" class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 md:left-0 glass sg-vt-sidebar rounded-none border-y-0 border-l-0 z-30">
            <div class="flex items-center gap-3 px-5 py-5 border-b border-white/60">
                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-brand-700 text-white shadow-sm" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c4.5 2.5 7 6.5 7 11a7 7 0 1 1-14 0c0-4.5 2.5-8.5 7-11Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v9m0-4.5 3-2.5M12 14.5 9 12" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold tracking-tight text-brand-900 leading-tight">
                        {{ config('app.name', 'SisaGuna') }}
                    </p>
                    <p class="truncate text-xs font-medium text-brand-800">
                        Sisa MBG, jadi guna.
                    </p>
                </div>
            </div>

            <nav aria-label="Navigasi Utama" class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
                @foreach ($navLinks as $item)
                    @php
                        $isActive = is_array($item['active'])
                            ? request()->routeIs(...$item['active'])
                            : request()->routeIs($item['active']);
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif
                        class="sg-transition flex items-center gap-3 min-h-[44px] px-3.5 py-2.5 text-sm {{ $isActive ? 'glass-pill text-brand-900 font-bold' : 'rounded-xl text-brand-900/85 font-medium border border-transparent hover:bg-white/55 hover:text-brand-900' }}"
                    >
                        <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span class="truncate flex-1">{{ $item['label'] }}</span>
                        @if (($item['badge_key'] ?? null) === 'mitra_available')
                            @php $jumlahTersediaNav = (int) ($mitraAvailableCount ?? 0); @endphp
                            <span
                                data-mitra-available-badge
                                class="{{ $jumlahTersediaNav > 0 ? 'inline-flex' : 'hidden' }} items-center justify-center min-w-[22px] h-[22px] rounded-full bg-accent-600 px-1.5 text-[11px] font-bold text-white"
                            >
                                {{ Angka::format($jumlahTersediaNav) }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/60 p-4 space-y-3 bg-white/35">
                @php
                    $maxMenitBgn = (int) config('foodsafety.max_menit_sejak_matang');
                    $jamMaksBgn = intdiv($maxMenitBgn, 60);
                    $kondisiBgn = implode(', ', (array) config('foodsafety.kondisi_boleh_distribusi'));
                @endphp

                <div class="rounded-2xl border border-brand-200 bg-brand-50/90 p-3 text-xs">
                    <p class="font-bold text-brand-900">Aturan {{ $jamMaksBgn }} jam BGN</p>
                    <p class="mt-1 text-brand-800 leading-relaxed">
                        Batas konsumsi maksimal {{ $jamMaksBgn }} jam (@angka($maxMenitBgn) menit) sejak matang dalam kondisi {{ $kondisiBgn }}.
                    </p>
                </div>

                <div class="flex items-center gap-3 min-w-0">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-900" aria-hidden="true">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-brand-900">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="truncate text-xs font-semibold text-brand-800">
                            {{ auth()->user()->role_label }}
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="secondary" type="submit" class="w-full" loading-text="Keluar...">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd" />
                            <path fill-rule="evenodd" d="M19 10a.75.75 0 0 0-.75-.75H8.704l1.048-.943a.75.75 0 1 0-1.004-1.114l-2.5 2.25a.75.75 0 0 0 0 1.114l2.5 2.25a.75.75 0 1 0 1.004-1.114l-1.048-.943h9.546A.75.75 0 0 0 19 10Z" clip-rule="evenodd" />
                        </svg>
                        <span>Keluar</span>
                    </x-button>
                </form>
            </div>
        </aside>

        {{-- Mobile Top Bar Ringkas --}}
        <header id="mobile-topbar" class="md:hidden sticky top-0 z-30 glass rounded-none border-x-0 border-t-0">
            <div class="flex items-center justify-between gap-2 px-4 py-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-white" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c4.5 2.5 7 6.5 7 11a7 7 0 1 1-14 0c0-4.5 2.5-8.5 7-11Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-brand-900 leading-tight">
                            {{ config('app.name', 'SisaGuna') }}
                        </p>
                        <p class="truncate text-[11px] font-medium text-brand-800">
                            {{ auth()->user()->name }} · <span class="font-bold text-brand-900">{{ auth()->user()->role_label }}</span>
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <x-button variant="secondary" type="submit" class="px-3 text-xs" loading-text="Keluar...">
                        Keluar
                    </x-button>
                </form>
            </div>
        </header>

        {{-- Area Konten Utama Terautentikasi --}}
        <div class="flex-1 flex flex-col md:pl-64 min-w-0">
            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-8 pb-28 md:pb-10 min-w-0">
                @yield('content')
            </main>

            <footer class="hidden md:block border-t border-cream-200/70 bg-white/70">
                <div class="max-w-6xl mx-auto px-6 lg:px-8 py-4 flex items-center justify-between text-xs text-brand-800">
                    <span>{{ config('app.name', 'SisaGuna') }} — Sisa MBG, jadi guna.</span>
                    <span>Penyaluran Pangan Sekolah Berbasis Keamanan Pangan BGN</span>
                </div>
            </footer>
        </div>

        {{-- Bottom Navigation Mobile: pil melayang kaca dengan indikator aktif kapsul kaca & aman safe-area --}}
        <nav
            id="mobile-bottom-nav"
            aria-label="Navigasi Bawah"
            class="md:hidden fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-40 mx-auto max-w-md rounded-full glass sg-vt-bottom-nav p-1.5"
        >
            <div class="grid {{ count($navLinks) === 1 ? 'grid-cols-1' : 'grid-cols-3' }} gap-1">
                @foreach ($navLinks as $item)
                    @php
                        $isActive = is_array($item['active'])
                            ? request()->routeIs(...$item['active'])
                            : request()->routeIs($item['active']);
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif
                        class="sg-transition flex flex-col items-center justify-center gap-0.5 min-h-[48px] px-2 py-1 text-[11px] {{ $isActive ? 'glass-pill text-brand-900 font-bold' : 'rounded-full text-brand-900/80 font-semibold hover:bg-white/45 hover:text-brand-900' }}"
                    >
                        <span class="relative inline-flex">
                            <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                            @if (($item['badge_key'] ?? null) === 'mitra_available')
                                @php $jumlahTersediaNav = (int) ($mitraAvailableCount ?? 0); @endphp
                                <span
                                    data-mitra-available-badge
                                    class="{{ $jumlahTersediaNav > 0 ? 'inline-flex' : 'hidden' }} absolute -top-1.5 -right-2.5 items-center justify-center min-w-[18px] h-[18px] rounded-full bg-accent-600 px-1 text-[10px] font-bold text-white"
                                >
                                    {{ Angka::format($jumlahTersediaNav) }}
                                </span>
                            @endif
                        </span>
                        <span class="truncate max-w-full">{{ $item['short'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>

        {{-- Dialog Konfirmasi Kaca Aksesibel untuk aksi sensitif --}}
        <dialog
            id="sg-confirm-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="sg-confirm-title"
            aria-describedby="sg-confirm-message"
            class="fixed glass rounded-3xl p-6 max-w-md w-[calc(100%-2rem)] mx-auto my-auto text-brand-900"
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
                    class="sg-transition inline-flex items-center justify-center min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-white/95 px-4 py-2 text-sm font-semibold text-brand-900 hover:bg-brand-50 cursor-pointer"
                >
                    Batal
                </button>
                <button
                    id="sg-confirm-accept"
                    type="button"
                    class="sg-transition inline-flex items-center justify-center min-h-[44px] rounded-[var(--radius-control)] bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 cursor-pointer"
                >
                    Ya, Lanjutkan
                </button>
            </div>
        </dialog>
    @else
        {{-- Layout Halaman Publik (Landing & Login) --}}
        @yield('guest_header')

        <main class="flex-1 min-w-0">
            @yield('content')
        </main>

        @hasSection('guest_footer')
            @yield('guest_footer')
        @else
            <footer class="border-t border-cream-200/70 bg-white/75">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 text-center text-xs text-brand-800">
                    {{ config('app.name', 'SisaGuna') }} — Sisa MBG, jadi guna.
                </div>
            </footer>
        @endif
    @endauth
</body>
</html>
