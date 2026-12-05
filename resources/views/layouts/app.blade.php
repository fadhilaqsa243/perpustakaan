<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Perpustakaan Mini')</title>
    <style>
        :root { --border:#d0d7de; --muted:#57606a; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color:#1f2328; background:#f6f8fa; }
        header { background:#fff; border-bottom:1px solid var(--border); }
        .container { max-width: 900px; margin: 0 auto; padding: 0 16px; }
        .bar { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 0; }
        .brand { font-weight:600; }
        nav a { margin-left:16px; text-decoration:none; color:#0969da; }
        .mode-banner { padding:8px 16px; font-weight:700; font-size:13px; letter-spacing:.04em; text-transform:uppercase; }
        .mode-vuln { background:#ffebe9; color:#cf222e; border-bottom:1px solid #ff818266; }
        .mode-secure { background:#dafbe1; color:#116329; border-bottom:1px solid #4ac26b66; }
        main { padding:32px 0; }
        .card { background:#fff; border:1px solid var(--border); border-radius:8px; padding:20px; }
        .card h2 { margin-top:0; }
        .muted { color: var(--muted); font-size:14px; }
        .grid { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .btn { display:inline-block; margin-top:8px; padding:8px 14px; border-radius:6px; background:#1f883d; color:#fff; text-decoration:none; }
        .btn-danger { background:#cf222e; }
        .btn[aria-disabled="true"] { background:#8c959f; pointer-events:none; }
        .alert { border:1px solid var(--border); background:#fff8c5; border-radius:6px; padding:12px; margin-bottom:16px; }
        footer { padding:24px 0; color:var(--muted); font-size:13px; }
    </style>
</head>
<body>
@if (($mode ?? null) === 'vuln')
    <div class="mode-banner mode-vuln">Mode Vulnerable — Localhost Only</div>
@elseif (($mode ?? null) === 'secure')
    <div class="mode-banner mode-secure">Mode Secure</div>
@endif
<header>
    <div class="container bar">
        <span class="brand">Perpustakaan Mini</span>
        <nav>
            <a href="/">Beranda</a>
            <a href="{{ url('/secure/login') }}">Secure</a>
            @if (config('security.enable_vuln_routes'))
                <a href="{{ url('/vuln/login') }}">Vulnerable</a>
            @endif
        </nav>
    </div>
</header>
<main>
    <div class="container">
        @yield('content')
    </div>
</main>
<footer>
    <div class="container">Tugas Keamanan Sistem Komputer — data seluruhnya fiktif.</div>
</footer>
</body>
</html>
