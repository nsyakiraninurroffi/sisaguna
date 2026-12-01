@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem')

@section('content')
    <x-page-header
        title="Log Aktivitas Sistem"
        subtitle="Catatan seluruh perubahan status donasi, verifikasi mitra, dan aksi otomatis sistem."
    >
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.logs.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="action" class="sr-only">Filter Aksi</label>
                <select
                    id="action"
                    name="action"
                    class="min-h-[44px] rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/20"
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
        <div class="space-y-3">
            @foreach ($logs as $log)
                <x-card as="article" padding="p-4 sm:p-5">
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

        @if ($logs->hasPages())
            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
@endsection
