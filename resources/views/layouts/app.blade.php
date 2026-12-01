<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'SisaGuna')) - {{ config('app.name', 'SisaGuna') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased">
    @php
        $navLinks = [];
        if (auth()->check()) {
            $currentUser = auth()->user();
            if ($currentUser->role === 'admin') {
                $navLinks = [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
                    ['label' => 'Kelola Mitra', 'route' => 'admin.mitra.index', 'active' => 'admin.mitra.*'],
                    ['label' => 'Log Aktivitas', 'route' => 'admin.logs.index', 'active' => 'admin.logs.*'],
                ];
            } elseif ($currentUser->role === 'pic') {
                $navLinks = [
                    ['label' => 'Dashboard', 'route' => 'pic.dashboard', 'active' => 'pic.dashboard'],
                    ['label' => 'Donasi Saya', 'route' => 'pic.donations.index', 'active' => ['pic.donations.index', 'pic.donations.show']],
                    ['label' => 'Buat Donasi', 'route' => 'pic.donations.create', 'active' => 'pic.donations.create'],
                ];
            } elseif ($currentUser->role === 'mitra' && $currentUser->is_verified) {
                $navLinks = [
                    ['label' => 'Dashboard', 'route' => 'mitra.dashboard', 'active' => 'mitra.dashboard'],
                    ['label' => 'Donasi Tersedia', 'route' => 'mitra.donations.index', 'active' => 'mitra.donations.index'],
                    ['label' => 'Riwayat Klaim', 'route' => 'mitra.claims.index', 'active' => 'mitra.claims.index'],
                ];
            }
        }
    @endphp

    <header class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 py-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-700 text-sm font-bold text-white" aria-hidden="true">
                        SG
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-base sm:text-lg font-bold text-gray-900 leading-tight">
                            {{ config('app.name', 'SisaGuna') }}
                        </p>
                        <p class="truncate text-xs text-gray-600">
                            Sisa MBG, jadi guna.
                        </p>
                    </div>
                </div>

                @auth
                    <div class="hidden md:flex items-center gap-5">
                        @if (count($navLinks) > 0)
                            <nav aria-label="Menu Utama" class="flex items-center gap-1.5 text-sm">
                                @foreach ($navLinks as $item)
                                    @php
                                        $isActive = is_array($item['active'])
                                            ? request()->routeIs(...$item['active'])
                                            : request()->routeIs($item['active']);
                                    @endphp
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($isActive) aria-current="page" @endif
                                        class="inline-flex items-center min-h-[44px] rounded-lg px-3 py-2 font-medium transition {{ $isActive ? 'bg-brand-50 text-brand-800 border border-brand-200 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-800' }}"
                                    >
                                        {{ $item['label'] }}
                                    </a>
                                @endforeach
                            </nav>
                        @endif

                        <div class="text-right border-l border-gray-200 pl-4">
                            <p class="text-sm font-semibold text-gray-900">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="text-xs font-medium uppercase tracking-wide text-brand-700">
                                {{ auth()->user()->role }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <x-button variant="secondary" type="submit" loading-text="Memproses...">
                                Keluar
                            </x-button>
                        </form>
                    </div>

                    <button
                        id="nav-toggle"
                        type="button"
                        aria-expanded="false"
                        aria-controls="mobile-menu"
                        aria-label="Buka menu navigasi"
                        class="md:hidden inline-flex h-11 w-11 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 cursor-pointer"
                    >
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                @endauth
            </div>

            @auth
                <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 py-3 space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                            <p class="text-xs font-medium uppercase tracking-wide text-brand-700">{{ auth()->user()->role }}</p>
                        </div>
                    </div>

                    @if (count($navLinks) > 0)
                        <nav aria-label="Menu Mobile" class="flex flex-col gap-1">
                            @foreach ($navLinks as $item)
                                @php
                                    $isActive = is_array($item['active'])
                                        ? request()->routeIs(...$item['active'])
                                        : request()->routeIs($item['active']);
                                @endphp
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="flex items-center min-h-[44px] rounded-lg px-3 py-2 text-sm font-medium {{ $isActive ? 'bg-brand-50 text-brand-800 border border-brand-200 font-semibold' : 'text-gray-700 hover:bg-gray-100' }}"
                                >
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <x-button variant="secondary" type="submit" class="w-full" loading-text="Memproses...">
                            Keluar
                        </x-button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        @if (session('success'))
            <x-alert type="success" class="mb-6">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (session('error'))
            <x-alert type="error" class="mb-6">
                {{ session('error') }}
            </x-alert>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 text-center text-xs text-gray-600">
            {{ config('app.name', 'SisaGuna') }} — Sisa MBG, jadi guna.
        </div>
    </footer>
</body>
</html>
