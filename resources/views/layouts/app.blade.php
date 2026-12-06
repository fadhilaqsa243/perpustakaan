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
        .container { max-width: 960px; margin: 0 auto; padding: 0 16px; }
        .bar { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 0; flex-wrap:wrap; }
        .brand { font-weight:600; }
        nav { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
        nav a, nav button { text-decoration:none; color:#0969da; background:none; border:0; font:inherit; cursor:pointer; padding:0; }
        .mode-banner { padding:8px 16px; font-weight:700; font-size:13px; letter-spacing:.04em; text-transform:uppercase; }
        .mode-vuln { background:#ffebe9; color:#cf222e; border-bottom:1px solid #ff818266; }
        .mode-secure { background:#dafbe1; color:#116329; border-bottom:1px solid #4ac26b66; }
        main { padding:32px 0; }
        .card { background:#fff; border:1px solid var(--border); border-radius:8px; padding:20px; }
        .card h2 { margin-top:0; }
        .muted { color: var(--muted); font-size:14px; }
        .grid { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .btn { display:inline-block; margin-top:8px; padding:8px 14px; border-radius:6px; background:#1f883d; color:#fff; text-decoration:none; border:0; font:inherit; cursor:pointer; }
        .btn-danger { background:#cf222e; }
        .btn-plain { background:#f6f8fa; color:#1f2328; border:1px solid var(--border); }
        .btn-small { margin:0; padding:4px 8px; font-size:13px; }
        .btn[aria-disabled="true"] { background:#8c959f; pointer-events:none; }
        .alert { border:1px solid var(--border); background:#fff8c5; border-radius:6px; padding:12px; margin-bottom:16px; }
        .alert-error { background:#ffebe9; border-color:#ff818266; }
        table { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--border); border-radius:8px; overflow:hidden; }
        th, td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--border); font-size:14px; vertical-align:top; }
        th { background:#f6f8fa; font-weight:600; }
        tr:last-child td { border-bottom:0; }
        form.stack label { display:block; margin-bottom:12px; font-size:14px; font-weight:600; }
        form.stack input, form.stack select, form.stack textarea { display:block; width:100%; margin-top:6px; padding:8px 10px; border:1px solid var(--border); border-radius:6px; font:inherit; font-weight:400; }
        .actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .actions form { margin:0; }
        .badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:12px; background:#eaeef2; }
        .page-head { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; }
        .page-head h1 { margin:0; font-size:24px; }
        footer { padding:24px 0; color:var(--muted); font-size:13px; }
    </style>
</head>
<body>
@php
    $mode = $mode ?? null;
    $isVuln = $mode === 'vuln';
    $prefix = $isVuln ? 'vuln' : 'secure';
    $vulnUser = session('vuln_user_id') ? session('vuln_user_name') : null;
@endphp
@if ($isVuln)
    <div class="mode-banner mode-vuln">Mode Vulnerable — Localhost Only</div>
@elseif ($mode === 'secure')
    <div class="mode-banner mode-secure">Mode Secure</div>
@endif
<header>
    <div class="container bar">
        <span class="brand">Perpustakaan Mini</span>
        <nav>
            <a href="/">Beranda</a>
            <a href="{{ url('/'.$prefix.'/buku') }}">Buku</a>
            <a href="{{ url('/'.$prefix.'/peminjaman') }}">Peminjaman</a>
            @if ($isVuln ? session('vuln_user_id') : auth()->check())
                <a href="{{ url('/'.$prefix.'/profil') }}">Profil</a>
                @if ($isVuln ? session('vuln_user_role') === 'admin' : auth()->user()->isAdmin())
                    <a href="{{ url('/'.$prefix.'/anggota') }}">Anggota</a>
                @endif
            @endif
            @if ($isVuln)
                <a href="{{ url('/secure/login') }}">Mode Secure</a>
                @if ($vulnUser)
                    <span class="muted">{{ $vulnUser }} ({{ session('vuln_user_role') }})</span>
                    <form method="POST" action="{{ url('/vuln/logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ url('/vuln/login') }}">Masuk</a>
                @endif
            @else
                @if (config('security.enable_vuln_routes'))
                    <a href="{{ url('/vuln/login') }}">Mode Vulnerable</a>
                @endif
                @if (auth()->check())
                    <span class="muted">{{ auth()->user()->nama }} ({{ auth()->user()->role }})</span>
                    <form method="POST" action="{{ url('/secure/logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ url('/secure/login') }}">Masuk</a>
                @endif
            @endif
        </nav>
    </div>
</header>
<main>
    <div class="container">
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif
        @yield('content')
    </div>
</main>
<footer>
    <div class="container">Tugas Keamanan Sistem Komputer — data seluruhnya fiktif.</div>
</footer>
<script src="{{ asset('js/confirm.js') }}" defer></script>
</body>
</html>
