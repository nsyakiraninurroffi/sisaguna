@use('App\Support\Angka')
@extends('layouts.app')

@section('title', 'Riwayat Klaim')
@section('live', 'halaman')

@section('content')
    <x-page-header
        title="Riwayat Klaim Saya"
        subtitle="Kelola konfirmasi serah terima donasi yang telah Anda klaim dari sekolah."
    >
        <x-slot:actions>
            <x-button variant="primary" :href="route('mitra.donations.index')">
                Cari Donasi Tersedia
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" title="Aksi klaim belum dapat diproses" class="mb-5">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if ($claims->isEmpty())
        <x-empty-state
            title="Belum ada riwayat klaim"
            description="Anda belum pernah mengklaim donasi makanan. Buka daftar donasi tersedia untuk mengambil paket makanan terdekat."
        >
            <x-button variant="primary" :href="route('mitra.donations.index')">
                Lihat Donasi Tersedia
            </x-button>
        </x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($claims as $claim)
                @php
                    $donation = $claim->foodDonation;
                @endphp

                <x-card as="article" hover>
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="min-w-0 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$claim->status" />
                                @if ($donation)
                                    <x-status-badge :status="$donation->route" />
                                @endif
                            </div>

                            <h2 class="text-base sm:text-lg font-bold text-gray-900">
                                {{ $donation?->menu_name ?? 'Donasi #' . $claim->food_donation_id }}
                            </h2>

                            <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-xs sm:text-sm text-gray-600">
                                @if ($donation)
                                    <span class="font-semibold text-gray-900">@angka($donation->portions) porsi</span>
                                    <span>Asal: {{ $donation->pic?->organization_name ?? $donation->pic?->name ?? '-' }}</span>
                                @endif
                                <span>
                                    Jarak:
                                    <strong class="text-gray-900">{{ $claim->distance_km !== null ? Angka::format($claim->distance_km, 2) . ' km' : '-' }}</strong>
                                </span>
                                <span>Diklaim: {{ $claim->claimed_at->locale('id')->diffForHumans() }} ({{ $claim->claimed_at->format('d/m/Y H:i') }} WIB)</span>
                                @if ($claim->picked_up_at)
                                    <span>Diambil: {{ $claim->picked_up_at->format('d/m/Y H:i') }} WIB</span>
                                @endif
                            </div>

                            @if ($claim->status === 'ditolak' && $claim->reject_reason)
                                <x-alert type="error" class="mt-2">
                                    Alasan penolakan: {{ $claim->reject_reason }}
                                </x-alert>
                            @endif
                        </div>

                        @if ($claim->status === 'menunggu')
                            <div class="flex flex-col sm:flex-row lg:flex-col items-stretch gap-3 border-t lg:border-t-0 pt-4 lg:pt-0 border-cream-200 shrink-0 lg:w-72">
                                <form method="POST" action="{{ route('mitra.claims.complete', $claim) }}">
                                    @csrf
                                    <x-button variant="primary" type="submit" class="w-full" loading-text="Memproses...">
                                        Tandai Selesai
                                    </x-button>
                                </form>

                                <form method="POST" action="{{ route('mitra.claims.cancel', $claim) }}">
                                    @csrf
                                    <x-button
                                        variant="secondary"
                                        type="submit"
                                        class="w-full"
                                        loading-text="Membatalkan..."
                                        confirm="Batalkan klaim ini? Donasi akan dikembalikan agar bisa diambil mitra lain."
                                    >
                                        Batalkan Klaim
                                    </x-button>
                                </form>

                                <form method="POST" action="{{ route('mitra.claims.reject', $claim) }}" class="hidden md:flex md:flex-col gap-2">
                                    @csrf
                                    <label for="reject_reason_{{ $claim->id }}" class="sr-only">
                                        Alasan penolakan
                                    </label>
                                    <input
                                        id="reject_reason_{{ $claim->id }}"
                                        type="text"
                                        name="reject_reason"
                                        required
                                        maxlength="255"
                                        placeholder="Alasan penolakan (wajib)"
                                        class="sg-transition w-full min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-field px-3 py-2 text-xs sm:text-sm text-brand-900 placeholder:text-gray-500 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/20"
                                    >
                                    <x-button
                                        variant="danger"
                                        type="submit"
                                        class="shrink-0"
                                        loading-text="Memproses..."
                                        confirm="Yakin ingin menolak serah terima donasi ini?"
                                    >
                                        Tolak
                                    </x-button>
                                </form>

                                <x-button
                                    variant="danger"
                                    type="button"
                                    class="md:hidden w-full"
                                    data-open-reject-sheet
                                    data-action="{{ route('mitra.claims.reject', $claim) }}"
                                    data-menu-name="{{ $donation?->menu_name ?? 'Donasi #' . $claim->food_donation_id }}"
                                >
                                    Tolak dengan Alasan
                                </x-button>
                            </div>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        {{-- Bottom Sheet Mobile untuk Penolakan Klaim dengan Alasan --}}
        <dialog
            id="sg-reject-sheet"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sg-reject-sheet-title"
            class="sg-bottom-sheet glass fixed inset-x-0 bottom-0 top-auto m-0 w-full max-w-none rounded-t-3xl border-b-0 p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-brand-900"
        >
            <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-brand-900/25" aria-hidden="true"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="sg-reject-sheet-title" class="text-base font-bold text-brand-900">
                        Tolak Serah Terima
                    </h2>
                    <p id="sg-reject-sheet-menu" class="mt-0.5 text-xs font-semibold text-brand-800"></p>
                </div>
                <button
                    id="sg-reject-sheet-close"
                    type="button"
                    aria-label="Tutup panel penolakan"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-brand-800 hover:bg-field cursor-pointer"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <form id="sg-reject-sheet-form" method="POST" action="" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="sg-reject-sheet-reason" class="block text-sm font-semibold text-brand-900">
                        Alasan Penolakan <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="sg-reject-sheet-reason"
                        type="text"
                        name="reject_reason"
                        required
                        maxlength="255"
                        placeholder="Tuliskan alasan penolakan serah terima"
                        class="sg-transition mt-1.5 block w-full min-h-[46px] rounded-[var(--radius-control)] border border-cream-300 bg-field px-3.5 py-2.5 text-sm text-brand-900 placeholder:text-gray-500 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/20"
                    >
                </div>

                <x-button
                    variant="danger"
                    type="submit"
                    class="w-full"
                    loading-text="Memproses..."
                    confirm="Yakin ingin menolak serah terima donasi ini?"
                >
                    Konfirmasi Tolak
                </x-button>
            </form>
        </dialog>

        @if ($claims->hasPages())
            <div class="mt-6">
                {{ $claims->links() }}
            </div>
        @endif
    @endif
@endsection
