@props([
    'status' => 'tersedia',
    'label' => null,
])

@php
    $config = match ($status) {
        'tersedia' => [
            'text' => 'Tersedia',
            'classes' => 'bg-brand-100 text-brand-900 border-brand-200',
            'icon' => 'check-circle',
        ],
        'diklaim' => [
            'text' => 'Diklaim',
            'classes' => 'bg-sky-100 text-sky-900 border-sky-200',
            'icon' => 'clock',
        ],
        'selesai' => [
            'text' => 'Selesai',
            'classes' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
            'icon' => 'check-circle',
        ],
        'ditolak' => [
            'text' => 'Ditolak',
            'classes' => 'bg-red-100 text-red-900 border-red-200',
            'icon' => 'x-circle',
        ],
        'kedaluwarsa' => [
            'text' => 'Kedaluwarsa',
            'classes' => 'bg-cream-100 text-stone-800 border-cream-300',
            'icon' => 'exclamation',
        ],
        'daur_ulang' => [
            'text' => 'Daur Ulang',
            'classes' => 'bg-accent-100 text-accent-800 border-accent-200',
            'icon' => 'recycle',
        ],
        'distribusi' => [
            'text' => 'Distribusi',
            'classes' => 'bg-brand-50 text-brand-800 border-brand-200',
            'icon' => 'check-circle',
        ],
        'menunggu' => [
            'text' => 'Menunggu',
            'classes' => 'bg-accent-100 text-accent-800 border-accent-200',
            'icon' => 'clock',
        ],
        'dibatalkan' => [
            'text' => 'Dibatalkan',
            'classes' => 'bg-cream-100 text-stone-700 border-cream-300',
            'icon' => 'x-circle',
        ],
        'terverifikasi' => [
            'text' => 'Terverifikasi',
            'classes' => 'bg-brand-100 text-brand-900 border-brand-200',
            'icon' => 'check-circle',
        ],
        'belum_terverifikasi' => [
            'text' => 'Belum Terverifikasi',
            'classes' => 'bg-accent-100 text-accent-800 border-accent-200',
            'icon' => 'clock',
        ],
        default => [
            'text' => ucfirst((string) $status),
            'classes' => 'bg-cream-100 text-stone-800 border-cream-300',
            'icon' => 'exclamation',
        ],
    };

    $displayText = $label ?? $config['text'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold', $config['classes']]) }}>
    @if ($config['icon'] === 'check-circle')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
        </svg>
    @elseif ($config['icon'] === 'clock')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
        </svg>
    @elseif ($config['icon'] === 'x-circle')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm2.78-10.78a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72Z" clip-rule="evenodd" />
        </svg>
    @elseif ($config['icon'] === 'recycle')
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.989a.75.75 0 0 0-.75.75v4.242a.75.75 0 0 0 1.5 0v-2.43l.31.31a7 7 0 0 0 11.712-3.138.75.75 0 0 0-1.449-.39Zm1.06-7.173a.75.75 0 0 0-1.5 0v2.43l-.31-.31A7 7 0 0 0 2.85 9.51a.75.75 0 1 0 1.449.39 5.5 5.5 0 0 1 9.201-2.466l.312.311h-2.433a.75.75 0 0 0 0 1.5h4.243a.75.75 0 0 0 .75-.75V4.25Z" clip-rule="evenodd" />
        </svg>
    @else
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
        </svg>
    @endif
    <span>{{ $displayText }}</span>
</span>
