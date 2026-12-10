<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#eef6f0">
<title>@yield('title', config('app.name', 'SisaGuna')) - {{ config('app.name', 'SisaGuna') }}</title>
{{-- Pasang tema sebelum render pertama supaya tidak berkedip. Hanya membaca localStorage dan preferensi sistem. --}}
<script>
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
        var brands = navigator.userAgentData && navigator.userAgentData.brands;
        if (glass !== 'solid' && brands && brands.some(function (b) { return b.brand === 'Chromium'; })) {
            d.classList.add('sg-refract');
        }
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', dark ? '#09110d' : '#eef6f0');
    })();
</script>
<style>
    @supports (view-transition-name: none) {
        @view-transition {
            navigation: auto;
        }
    }
</style>
@vite(['resources/css/app.css', 'resources/js/app.js'])
