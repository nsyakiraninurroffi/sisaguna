{{-- Halaman galat berdiri sendiri: sengaja tidak memakai database, session, atau aset Vite agar tetap tampil saat sistem bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('kode') · SisaGuna</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: #fbfaf5; color: #14261c; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { width: 100%; max-width: 420px; background: #fff; border: 1px solid #e7e2d3; border-radius: 16px; padding: 32px 24px; text-align: center; }
        .kode { margin: 0; font-size: 14px; font-weight: 700; color: #166534; }
        h1 { margin: 8px 0; font-size: 22px; }
        p { margin: 0 0 24px; line-height: 1.6; color: #4b5563; }
        a { display: inline-block; min-height: 44px; line-height: 44px; padding: 0 20px; border-radius: 10px; background: #166534; color: #fff; text-decoration: none; font-weight: 600; }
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
