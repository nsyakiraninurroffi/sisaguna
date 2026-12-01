<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Food Rescue MBG')) - {{ config('app.name', 'Food Rescue MBG') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased">
    <header class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-green-700 text-sm font-bold text-white">
                        FR
                    </span>
                    <span class="truncate text-base sm:text-lg font-semibold text-gray-900">
                        {{ config('app.name', 'Food Rescue MBG') }}
                    </span>
                </div>

                @auth
                    <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 sm:gap-5 w-full sm:w-auto">
                        @if (auth()->user()->role === 'admin')
                            <nav aria-label="Menu Admin" class="flex flex-wrap items-center gap-2 sm:gap-3 text-sm">
                                <a
                                    href="{{ route('admin.dashboard') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Dashboard
                                </a>
                                <a
                                    href="{{ route('admin.mitra.index') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('admin.mitra.*') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Kelola Mitra
                                </a>
                                <a
                                    href="{{ route('admin.logs.index') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('admin.logs.*') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Log Aktivitas
                                </a>
                            </nav>
                        @elseif (auth()->user()->role === 'pic')
                            <nav aria-label="Menu PIC" class="flex flex-wrap items-center gap-2 sm:gap-3 text-sm">
                                <a
                                    href="{{ route('pic.dashboard') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('pic.dashboard') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Dashboard
                                </a>
                                <a
                                    href="{{ route('pic.donations.index') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('pic.donations.index', 'pic.donations.show') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Donasi Saya
                                </a>
                                <a
                                    href="{{ route('pic.donations.create') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('pic.donations.create') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Buat Donasi
                                </a>
                            </nav>
                        @elseif (auth()->user()->role === 'mitra' && auth()->user()->is_verified)
                            <nav aria-label="Menu Mitra" class="flex flex-wrap items-center gap-2 sm:gap-3 text-sm">
                                <a
                                    href="{{ route('mitra.dashboard') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('mitra.dashboard') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Dashboard
                                </a>
                                <a
                                    href="{{ route('mitra.donations.index') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('mitra.donations.index') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Donasi Tersedia
                                </a>
                                <a
                                    href="{{ route('mitra.claims.index') }}"
                                    class="rounded-md px-2.5 py-1.5 font-medium {{ request()->routeIs('mitra.claims.index') ? 'bg-green-50 text-green-700' : 'text-gray-600 hover:text-green-700' }}"
                                >
                                    Riwayat Klaim
                                </a>
                            </nav>
                        @endif

                        <div class="min-w-0 text-left sm:text-right">
                            <p class="truncate text-sm font-semibold text-gray-900">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="text-xs font-medium uppercase tracking-wide text-green-700">
                                {{ auth()->user()->role }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg border border-green-700 bg-white px-3.5 py-2 text-sm font-medium text-green-700 transition hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2 cursor-pointer"
                            >
                                Keluar
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 text-center text-xs text-gray-500">
            {{ config('app.name', 'Food Rescue MBG') }}
        </div>
    </footer>
</body>
</html>
