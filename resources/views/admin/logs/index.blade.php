@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">
                Log Aktivitas Sistem
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Catatan seluruh perubahan status donasi, verifikasi mitra, dan aksi otomatis sistem.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.logs.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="action" class="sr-only">Filter Aksi</label>
            <select
                id="action"
                name="action"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20"
            >
                <option value="">Semua Aksi</option>
                @foreach ($actions as $actionOption)
                    <option value="{{ $actionOption }}" @selected($selectedAction === $actionOption)>
                        {{ $actionOption }}
                    </option>
                @endforeach
            </select>

            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-800 cursor-pointer"
            >
                Filter
            </button>

            @if ($selectedAction)
                <a
                    href="{{ route('admin.logs.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if ($logs->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 sm:p-12 text-center shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Belum ada catatan aktivitas
            </h2>
            <p class="mt-2 mx-auto max-w-md text-sm text-gray-600">
                Tidak ada log aktivitas yang cocok dengan filter yang dipilih.
            </p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($logs as $log)
                <article class="rounded-xl border border-gray-200 bg-white p-4 sm:p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">
                            {{ $log->action }}
                        </span>
                        <span class="text-xs text-gray-500">
                            {{ $log->created_at->format('d/m/Y H:i:s') }} WIB
                        </span>
                    </div>

                    <p class="mt-2 text-sm text-gray-800">
                        {{ $log->description }}
                    </p>

                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                        <span>Pelaku: {{ $log->user?->name ?? 'Sistem' }}</span>
                        <span>Donasi: {{ $log->foodDonation?->menu_name ?? '-' }}</span>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($logs->hasPages())
            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
@endsection
