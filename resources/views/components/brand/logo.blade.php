@props([
    'size' => 'md',
    'text' => true,
    'tagline' => false,
])

@php
    /*
     * TODO(logo): letakkan berkas logo resmi di public/brand/logo.svg (atau logo.png, transparan).
     * Jika berkas ada, komponen ini otomatis memakainya. Jika belum, tampil lambang daun placeholder.
     * Catatan: bila memakai logo MBG/BGN, pastikan ketentuan penggunaan logonya mengizinkan.
     */
    $berkasLogo = collect(['svg', 'png', 'webp'])
        ->map(fn ($ext) => 'brand/logo.'.$ext)
        ->first(fn ($path) => file_exists(public_path($path)));

    $ukuran = match ($size) {
        'sm' => 'h-9 w-9',
        'lg' => 'h-14 w-14',
        default => 'h-11 w-11',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-3 min-w-0']) }}>
    @if ($berkasLogo)
        <img src="{{ asset($berkasLogo) }}" alt="" class="{{ $ukuran }} shrink-0 object-contain" width="44" height="44">
    @else
        <span class="{{ $ukuran }} inline-flex shrink-0 items-center justify-center rounded-[34%] bg-gradient-to-br from-[#2f855a] to-[#11472f] text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.35),0_6px_14px_-6px_rgb(17_71_47/0.7)]" aria-hidden="true">
            <svg class="h-[58%] w-[58%]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c4.5 2.5 7 6.5 7 11a7 7 0 1 1-14 0c0-4.5 2.5-8.5 7-11Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v9m0-4.5 3-2.5M12 14.5 9 12" />
            </svg>
        </span>
    @endif

    @if ($text)
        <span class="min-w-0 leading-tight">
            <span class="block truncate text-lg font-bold tracking-tight text-brand-900">{{ config('app.name', 'SisaGuna') }}</span>
            @if ($tagline)
                <span class="block truncate text-xs font-medium text-brand-800">Sisa MBG, jadi guna.</span>
            @endif
        </span>
    @endif
</span>
