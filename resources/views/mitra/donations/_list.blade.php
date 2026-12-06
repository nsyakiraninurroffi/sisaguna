@use('App\Support\Angka')
@php
    $donasiMendesak = $donations->getCollection()
        ->where('status', 'tersedia')
        ->filter(fn ($donation): bool => $foodSafetyService->sisaMenitAmbil($donation) < 30)
        ->values();
@endphp

@if ($donasiMendesak->isNotEmpty())
    <x-alert type="error" title="Segera klaim: Donasi hampir melewati batas waktu" class="mb-5">
        Ada @angka($donasiMendesak->count()) donasi tersedia dengan sisa waktu di bawah 30 menit:
        {{ $donasiMendesak->pluck('menu_name')->join(', ') }}.
    </x-alert>
@endif

@if ($donations->isEmpty())
    <x-empty-state
        title="Belum ada donasi tersedia saat ini"
        description="Saat ini belum ada donasi aktif yang sesuai dengan tipe kemitraan Anda. Silakan periksa kembali secara berkala atau cek riwayat klaim Anda."
    >
        <x-button variant="glass-primary" :href="route('mitra.claims.index')">
            Lihat Riwayat Klaim
        </x-button>
    </x-empty-state>
@else
    <div id="mitra-donations-grid" data-stagger-group class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ($donations as $donation)
            <x-donation-card
                :donation="$donation"
                :food-safety-service="$foodSafetyService"
                mode="mitra"
            />
        @endforeach
    </div>

    <div id="mitra-reachable-empty" class="hidden mt-2">
        <x-empty-state
            title="Tidak ada donasi yang sempat dijangkau"
            description="Pada halaman ini tidak terdapat donasi yang waktu tempuhnya mencukupi sisa batas ambil. Nonaktifkan filter di atas untuk melihat seluruh donasi."
        />
    </div>

    @if ($donations->hasPages())
        <div class="mt-6">
            {{ $donations->links() }}
        </div>
    @endif
@endif
