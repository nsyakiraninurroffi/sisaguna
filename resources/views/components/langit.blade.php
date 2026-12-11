@props([
    'chips' => true,
    'bubble' => null,
    'bind' => 'sky',
])

{{--
    Panel langit dekoratif: pagi (biru dan persik), siang, dan sore (biru tua dan merah muda).
    Fase awal mengikuti jam perangkat. Matahari dan bulan bergerak mengikuti busur,
    lalu maskot ikut berganti pose. Seluruh isinya dekoratif kecuali tombol pratinjau.
--}}
<div {{ $attributes->class(['sg-sky']) }} data-sky-scene>
    <div class="sg-sky-bg" aria-hidden="true">
        <span class="sg-sky-layer" data-sky-layer="pagi"></span>
        <span class="sg-sky-layer" data-sky-layer="siang"></span>
        <span class="sg-sky-layer" data-sky-layer="sore"></span>
        <span class="sg-stars" data-stars></span>
        <span class="sg-celestial sg-sun" data-sun></span>
        <span class="sg-celestial sg-moon" data-moon></span>
        <svg class="sg-hills" viewBox="0 0 400 120" preserveAspectRatio="none">
            <path d="M0 62C60 30 120 34 190 56s130 30 210-6V120H0Z" fill="#2e8f5f" opacity=".55" />
            <path d="M0 84c70-26 140-22 210-4s130 8 190-12v52H0Z" fill="#1f7a4d" />
        </svg>
    </div>

    <x-maskot class="sg-sky-mascot" :bubble="$bubble" :bind="$bind" />

    @if ($chips)
        <div class="sg-sky-chips" role="group" aria-label="Pratinjau langit menurut waktu">
            @foreach (['pagi' => 'Pagi', 'siang' => 'Siang', 'sore' => 'Sore'] as $kunci => $label)
                <button type="button" data-sky-chip="{{ $kunci }}" aria-pressed="false" class="sg-sky-chip">{{ $label }}</button>
            @endforeach
        </div>
    @endif

    {{ $slot }}
</div>
