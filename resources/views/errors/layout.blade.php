{{-- Halaman galat berdiri sendiri: sengaja tidak memakai database, session, atau aset Vite agar tetap tampil saat sistem bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>@yield('kode') · SisaGuna</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        :root { --bg1: #dff2e5; --bg2: #fcfaf5; --bg3: #ffe4cc; --card: rgba(255,255,255,.72); --edge: rgba(255,255,255,.85); --text: #0c3523; --muted: #3f4f47; --solid: #165b3c; --on: #fff; }
        @media (prefers-color-scheme: dark) { :root { --bg1: #0f2a1d; --bg2: #09110d; --bg3: #2a1a0f; --card: rgba(255,255,255,.08); --edge: rgba(255,255,255,.16); --text: #e8f8ef; --muted: #b6c5bc; --solid: #7fdcae; --on: #052415; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; align-items: center; justify-content: center; padding: 24px; color: var(--text); font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: radial-gradient(60% 50% at 15% 15%, var(--bg1), transparent 70%), radial-gradient(50% 50% at 90% 90%, var(--bg3), transparent 70%), var(--bg2); }
        main { width: 100%; max-width: 420px; background: var(--card); border: 1px solid var(--edge); border-radius: 28px; padding: 32px 24px; text-align: center; box-shadow: 0 12px 32px -12px rgba(16,40,28,.3); -webkit-backdrop-filter: blur(22px) saturate(1.6); backdrop-filter: blur(22px) saturate(1.6); }
        .kode { margin: 0; font-size: 14px; font-weight: 700; color: var(--solid); }
        h1 { margin: 8px 0; font-size: 22px; }
        p { margin: 0 0 24px; line-height: 1.6; color: var(--muted); }
        a { display: inline-block; min-height: 44px; line-height: 44px; padding: 0 20px; border-radius: 12px; background: var(--solid); color: var(--on); text-decoration: none; font-weight: 600; }
        a:focus-visible { outline: 3px solid var(--text); outline-offset: 2px; }
        @media (prefers-reduced-transparency: reduce) { main { -webkit-backdrop-filter: none; backdrop-filter: none; background: var(--bg2); } }
    </style>
</head>
<body>
    <main>
        <p class="kode">Galat @yield('kode')</p>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
