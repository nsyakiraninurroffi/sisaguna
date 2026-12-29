<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#eef6f0">
<title>@yield('title', config('app.name', 'SisaGuna')) - {{ config('app.name', 'SisaGuna') }}</title>
<meta name="description" content="@yield('description', 'SisaGuna menyalurkan surplus ompreng MBG sekolah yang masih aman kepada panti dan komunitas, serta mengalihkan sisanya ke daur ulang. Sisa MBG, jadi guna.')">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SisaGuna">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
@hasSection('seo')
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'SisaGuna') }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('title') - {{ config('app.name', 'SisaGuna') }}">
    <meta property="og:description" content="@yield('description')">
    <meta property="og:url" content="{{ url('/') }}">
    @if (file_exists(public_path('brand/og.png')))
        <meta property="og:image" content="{{ asset('brand/og.png') }}">
    @endif
    <meta name="twitter:card" content="summary">
@endif
{{-- Pasang tema sebelum render pertama supaya tidak berkedip. Hanya membaca localStorage dan preferensi sistem. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var d = document.documentElement;
        var theme = 'system';
        var glass = 'auto';
        try {
            theme = localStorage.getItem('sg-theme') || 'system';
            glass = localStorage.getItem('sg-glass') || 'auto';
        } catch (e) {}
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        d.dataset.theme = dark ? 'dark' : 'light';
        d.dataset.themePref = theme;
        if (glass === 'solid') d.dataset.glass = 'solid';
        var jam = new Date().getHours();
        d.dataset.sky = jam >= 5 && jam < 11 ? 'pagi' : (jam >= 11 && jam < 15 ? 'siang' : 'sore');
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) d.classList.add('sg-reveal');
        var brands = navigator.userAgentData && navigator.userAgentData.brands;
        if (glass !== 'solid' && brands && brands.some(function (b) { return b.brand === 'Chromium'; })) {
            d.classList.add('sg-refract');
        }
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', dark ? '#09110d' : '#eef6f0');
    })();
</script>
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    @supports (view-transition-name: none) {
        @view-transition {
            navigation: auto;
        }
    }
</style>
@vite(['resources/css/app.css', 'resources/js/app.js'])
