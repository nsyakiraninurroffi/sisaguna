@props(['variant' => 'segment'])

@if ($variant === 'button')
    {{-- Tombol cepat: terang <-> gelap. Ikon dipilih lewat CSS sesuai tema aktif. --}}
    <button
        type="button"
        data-theme-cycle
        aria-label="Ganti tema tampilan"
        {{ $attributes->class(['sg-btn-tactile inline-flex h-11 w-11 items-center justify-center rounded-full glass-card text-brand-900 cursor-pointer']) }}
    >
        <x-nav-icon name="moon" class="h-5 w-5 dark:hidden" />
        <x-nav-icon name="sun" class="hidden h-5 w-5 dark:block" />
    </button>
@else
    <div {{ $attributes->class(['sg-segment']) }} style="--seg-n: 3; --seg-i: 0;" role="group" aria-label="Tema tampilan">
        <button type="button" data-theme-set="light" aria-pressed="false">
            <x-nav-icon name="sun" class="h-4 w-4" /> Terang
        </button>
        <button type="button" data-theme-set="dark" aria-pressed="false">
            <x-nav-icon name="moon" class="h-4 w-4" /> Gelap
        </button>
        <button type="button" data-theme-set="system" aria-pressed="false">
            <x-nav-icon name="monitor" class="h-4 w-4" /> Sistem
        </button>
    </div>
@endif
