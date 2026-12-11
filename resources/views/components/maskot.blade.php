@props([
    'pose' => 'netral',
    'bubble' => null,
    'bubbleSide' => 'top',
    'bind' => null,
])

{{--
    Maskot SisaGuna: daun kecil bernama "Guna" (karakter orisinal). Gambarnya dibuat oleh
    resources/js/mascot.js (SVG), termasuk napas, kedip, ikut menoleh, dan ganti pose dengan
    efek digores. Bila JS tidak berjalan, area ini kosong dan tidak mengganggu tata letak.
    Pose: netral, sapa, senang, ngantuk. `bind="login"` menghubungkan maskot dengan form masuk.
--}}
<div
    {{ $attributes->class(['sg-mascot']) }}
    data-mascot
    data-pose="{{ $pose }}"
    data-bubble-side="{{ $bubbleSide }}"
    @if ($bind) data-mascot-bind="{{ $bind }}" @endif
    @if ($bubble) data-bubble="{{ $bubble }}" @endif
>
    <p class="sg-mascot-bubble" data-mascot-bubble hidden></p>
    <div class="sg-mascot-stage" data-mascot-stage role="img" aria-label="Guna, maskot daun SisaGuna"></div>
</div>
