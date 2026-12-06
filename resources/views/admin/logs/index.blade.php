@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem')

@section('content')
    <x-page-header
        title="Log Aktivitas Sistem"
        subtitle="Catatan seluruh perubahan status donasi, verifikasi mitra, dan aksi otomatis sistem."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ]"
    >
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.logs.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="action" class="sr-only">Filter Aksi</label>
                <select
                    id="action"
                    name="action"
                    class="sg-transition min-h-[44px] rounded-[var(--radius-control)] border border-cream-300 bg-white/92 px-3 py-2 text-sm text-brand-900 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20"
                >
                    <option value="">Semua Aksi</option>
                    @foreach ($actions as $actionOption)
                        <option value="{{ $actionOption }}" @selected($selectedAction === $actionOption)>
                            {{ $actionOption }}
                        </option>
                    @endforeach
                </select>

                <x-button variant="primary" type="submit" loading-text="Memproses...">
                    Filter
                </x-button>

                @if ($selectedAction)
                    <x-button variant="secondary" :href="route('admin.logs.index')">
                        Reset
                    </x-button>
                @endif
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($logs->isEmpty())
        <x-empty-state
            title="Belum ada catatan aktivitas"
            description="Tidak ada log aktivitas yang cocok dengan filter yang dipilih."
        />
    @else
        {{-- Tampilan Kartu Mobile / Tablet --}}
        <div data-stagger-group class="space-y-3 lg:hidden">
            @foreach ($logs as $log)
                <x-card as="article" data-stagger-item padding="p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">
                            {{ $log->action }}
                        </span>
                        <span class="text-xs text-gray-600">
                            {{ $log->created_at->format('d/m/Y H:i:s') }} WIB
                        </span>
                    </div>

                    <p class="mt-2 text-sm text-gray-800">
                        {{ $log->description }}
                    </p>

                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                        <span>Pelaku: {{ $log->user?->name ?? 'Sistem' }}</span>
                        <span>Donasi: {{ $log->foodDonation?->menu_name ?? '-' }}</span>
                    </div>
                </x-card>
            @endforeach
        </div>

        {{-- Tampilan Tabel Desktop (tanpa efek kaca demi keterbacaan tabel panjang) --}}
        <x-card padding="p-0 overflow-hidden" class="hidden lg:block">
            <div class="overflow-x-auto">
                <table id="admin-logs-table" class="w-full text-left text-sm">
                    <thead class="bg-cream-100 border-b border-cream-200 text-xs font-bold uppercase tracking-wide text-gray-700">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Waktu (WIB)</th>
                            <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Aksi</th>
                            <th scope="col" class="px-5 py-3.5">Keterangan</th>
                            <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Pelaku</th>
                            <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Donasi</th>
                        </tr>
                    </thead>
                    <tbody data-stagger-group class="divide-y divide-cream-200 bg-white">
                        @foreach ($logs as $log)
                            <tr data-stagger-item class="hover:bg-cream-50/70 sg-transition">
                                <td class="px-5 py-3.5 align-top whitespace-nowrap text-xs text-gray-600">
                                    {{ $log->created_at->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-5 py-3.5 align-top whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 align-top text-xs sm:text-sm text-gray-800">
                                    {{ $log->description }}
                                </td>
                                <td class="px-5 py-3.5 align-top whitespace-nowrap text-xs font-medium text-gray-800">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-5 py-3.5 align-top text-xs text-gray-700">
                                    {{ $log->foodDonation?->menu_name ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        @if ($logs->hasPages())
            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
@endsection
