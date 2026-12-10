@props([
    'items' => [],
    'akun' => true,
])

{{--
    Liquid tab bar. Daftar tab berupa tautan biasa (bukan role=tab), jadi tetap berfungsi tanpa JS.
    Posisi awal lensa dihitung CSS dari --i dan --tabs, JS hanya menambah fisika pegas dan drag.
--}}
@php
    $indeksAktif = null;
    foreach ($items as $i => $item) {
        $aktif = is_array($item['active']) ? request()->routeIs(...$item['active']) : request()->routeIs($item['active']);
        $items[$i]['is_active'] = $aktif;
        if ($aktif && $indeksAktif === null) {
            $indeksAktif = $i;
        }
    }
    $jumlahTab = count($items) + ($akun ? 1 : 0);
@endphp

<nav
    aria-label="Navigasi utama"
    data-liquid-tabbar
    @if ($indeksAktif === null) data-empty @endif
    style="--tabs: {{ $jumlahTab }}; --i: {{ $indeksAktif ?? 0 }};"
    class="sg-tabbar glass sg-vt-tabbar"
>
    <div class="sg-tabbar-track" data-tabbar-track>
        <span class="sg-lens sg-vt-lens" data-lens aria-hidden="true"></span>

        @foreach ($items as $item)
            <a
                href="{{ route($item['route']) }}"
                data-tab
                draggable="false"
                @if ($item['is_active']) aria-current="page" @endif
                class="sg-tab"
            >
                <span class="relative inline-flex">
                    <x-nav-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                    @if (($item['badge_key'] ?? null) === 'mitra_available')
                        @php $jumlahTersediaNav = (int) ($mitraAvailableCount ?? 0); @endphp
                        <span
                            data-mitra-available-badge
                            class="{{ $jumlahTersediaNav > 0 ? 'inline-flex' : 'hidden' }} absolute -top-1.5 -right-3 items-center justify-center min-w-[18px] h-[18px] rounded-full bg-accent-solid px-1 text-[10px] font-bold text-white"
                        >
                            {{ \App\Support\Angka::format($jumlahTersediaNav) }}
                        </span>
                    @endif
                </span>
                <span class="lg:hidden">{{ $item['short'] }}</span>
                <span class="hidden lg:inline">{{ $item['label'] }}</span>
            </a>
        @endforeach

        @if ($akun)
            <button type="button" data-tab data-account-open aria-haspopup="dialog" aria-expanded="false" aria-controls="sg-account" class="sg-tab">
                <x-nav-icon name="user" class="h-5 w-5 shrink-0" />
                <span>Akun</span>
            </button>
        @endif
    </div>
</nav>
