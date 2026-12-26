{{--
    Kata dengan huruf yang bisa diseret (fisika Matter.js, lihat resources/js/draggable-word.js).
    Tanpa JS kata tampil sebagai teks biasa. Teks lengkap tersedia bagi pembaca layar.
    Spasi antar-span sengaja tidak ada agar tidak muncul celah di antara huruf.
--}}
@props(['kata' => 'SisaGuna', 'maks' => 112, 'suara' => true])
@php
    $huruf = mb_str_split(trim($kata));
    $akhir = count($huruf) - 1;
    $html = '';
    foreach ($huruf as $i => $h) {
        $html .= $h === ' '
            ? '<span class="dw-space">&nbsp;</span>'
            : '<span data-dw-char="1"'.($i === $akhir ? ' class="dw-last-tilt"' : '').'>'.e($h).'</span>';
    }
@endphp
<div {{ $attributes->class(['dw-lockup']) }}
     data-draggable-word
     data-dw-max-font="{{ (int) $maks }}"
     data-dw-sound="{{ $suara ? 'on' : 'off' }}"
     style="--dw-max: {{ (int) $maks }}px; --dw-em: {{ round(count($huruf) * 0.55, 2) }}">
    <span class="dw-sr-only">{{ $kata }}</span>
    <div class="dw-stage" aria-hidden="true">
        <div class="dw-word is-static" data-dw-word>{!! $html !!}</div>
    </div>
</div>
