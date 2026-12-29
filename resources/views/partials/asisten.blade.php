{{--
    Hanya dirender bila GEMINI_API_KEY terisi (lihat layouts/app.blade.php). jendela obrolan maskot asisten. Browser hanya berbicara dengan rute aplikasi sendiri (CSP connect-src 'self');
    pemanggilan Gemini terjadi di server sehingga kunci API tidak pernah sampai ke halaman ini.
--}}
@php
    $asistenPembuka = (array) config('asisten.bantuan_pembuka.'.auth()->user()->role, []);
    $asistenNama = (string) config('asisten.nama');
@endphp
<dialog id="sg-asisten" aria-labelledby="sg-asisten-judul" class="sg-sheet sg-asisten glass glass-thick sg-bottom-sheet">
    <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-brand-900/25 sm:hidden" aria-hidden="true"></div>

    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="sg-ompi-lencana inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-100" aria-hidden="true">
                <x-ompi class="h-9 w-9" />
            </span>
            <div class="min-w-0">
                <h2 id="sg-asisten-judul" class="truncate text-base font-bold text-brand-900">{{ $asistenNama }} <span class="font-semibold text-brand-800">· {{ config('asisten.sebutan') }}</span></h2>
                <p class="text-xs font-semibold text-brand-800">
                    <span class="sg-asisten-mode">Asisten SisaGuna · Didukung Gemini</span>
                </p>
            </div>
        </div>
        <button type="button" data-dialog-close aria-label="Tutup obrolan {{ $asistenNama }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-brand-800 hover:bg-brand-50 cursor-pointer">
            <x-nav-icon name="close" class="h-5 w-5" />
        </button>
    </div>

    <div class="sg-asisten-log mt-4" role="log" aria-live="polite" aria-relevant="additions" aria-label="Percakapan dengan {{ $asistenNama }}" data-asisten-log>
        <div class="sg-asisten-msg" data-peran="model">
            <p>Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}! Aku {{ $asistenNama }}, {{ config('asisten.sebutan') }} yang siap bantu kamu sebagai {{ auth()->user()->role_label }}.</p>
            <p>Tanya apa saja soal aturan 4 jam BGN, jalur distribusi dan daur ulang, atau cara memakai fitur di sini ya.</p>
        </div>
    </div>

    @if ($asistenPembuka !== [])
        <div class="mt-3 flex flex-wrap gap-2" data-asisten-saran>
            @foreach ($asistenPembuka as $saran)
                <button type="button" data-asisten-saran-item class="sg-asisten-chip">{{ $saran }}</button>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('asisten.tanya') }}" class="mt-3 flex items-end gap-2" data-asisten-form>
        @csrf
        <label for="sg-asisten-input" class="sr-only">Pertanyaan untuk {{ $asistenNama }}</label>
        <textarea
            id="sg-asisten-input"
            name="pertanyaan"
            rows="1"
            required
            minlength="2"
            maxlength="{{ (int) config('asisten.maks_pertanyaan', 500) }}"
            placeholder="Tanya {{ $asistenNama }} apa saja…"
            autocomplete="off"
            class="sg-asisten-input min-h-[44px] w-full resize-none rounded-[var(--radius-control)] border border-cream-300 bg-field px-3.5 py-2.5 text-sm text-brand-900"
            data-asisten-input
        ></textarea>
        <button type="button" aria-label="Kirim pertanyaan" class="sg-btn-tactile inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-solid text-on-solid cursor-pointer disabled:opacity-55 disabled:cursor-not-allowed" data-asisten-kirim>
            <x-nav-icon name="send" class="h-5 w-5" />
        </button>
    </form>

    <p class="mt-2 text-[11px] leading-snug text-gray-700">
        Jawaban {{ $asistenNama }} bersifat panduan penggunaan aplikasi, bukan saran medis. Jangan memasukkan kata sandi atau data pribadi.
    </p>
</dialog>
