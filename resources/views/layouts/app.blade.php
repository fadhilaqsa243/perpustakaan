<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BookBase')</title>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('{{ asset('fonts/plus-jakarta-sans.woff2') }}') format('woff2');
            font-weight: 200 800;
            font-display: swap;
        }
        :root {
            --brand:#2f6bff; --brand-soft:#edf3ff; --navy:#0b1c4d;
            --ink:#0d1526; --body:#5a6478; --muted:#8b95a7;
            --line:#eceff5; --line-soft:#f3f5f9; --chip:#f4f6fa;
            --border:#e4e9f2; --card:#fff; --danger:#d92d20;
        }
        * { box-sizing: border-box; }
        body {
            margin:0; font-family:'Plus Jakarta Sans', system-ui, -apple-system, "Segoe UI", sans-serif;
            color:var(--ink); background:#eef1f7; font-size:14px; line-height:1.5;
            -webkit-font-smoothing:antialiased;
        }
        a { color:var(--brand); }
        .ico { width:18px; height:18px; flex:0 0 auto; }

        .shell {
            max-width:none; margin:0; background:#fff; border-radius:0; overflow:hidden;
            display:grid; grid-template-columns:212px minmax(0,1fr);
            min-height:100vh;
        }
        .shell.is-guest { grid-template-columns:minmax(0,1fr); }

        /* ---------- sidebar ---------- */
        .sidebar { background:#fff; padding:22px 16px; display:flex; flex-direction:column; gap:20px; }
        .brand { display:flex; align-items:center; gap:9px; text-decoration:none; color:var(--ink); font-weight:700; font-size:17px; letter-spacing:-.2px; }
        .brand-mark { width:28px; height:28px; border-radius:9px; background:var(--brand); color:#fff; display:grid; place-items:center; }
        .nav { display:flex; flex-direction:column; gap:4px; }
        .nav-item {
            display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:10px;
            color:var(--muted); text-decoration:none; font-size:13px; font-weight:500;
            background:none; border:0; font-family:inherit; cursor:pointer; width:100%; text-align:left;
        }
        .nav-item .nav-ico { width:26px; height:26px; border-radius:8px; background:var(--chip); display:grid; place-items:center; color:#94a0b5; }
        .nav-item:hover { background:var(--line-soft); color:var(--body); }
        .nav-item.is-active { background:var(--brand-soft); color:var(--brand); font-weight:600; }
        .nav-item.is-active .nav-ico { background:#fff; color:var(--brand); }
        .nav-sep { height:1px; background:var(--line); margin:12px 4px; }
        .sidebar-foot { margin-top:auto; font-size:11px; color:var(--muted); padding:0 4px; }

        /* ---------- main ---------- */
        .main { background:#f8f9fd; display:flex; flex-direction:column; min-width:0; }
        .topbar {
            display:flex; align-items:center; gap:16px; padding:16px 22px; background:#fff;
            border-bottom:1px solid var(--line);
        }
        .search { flex:1; max-width:420px; display:flex; align-items:center; gap:9px; background:var(--chip); border-radius:11px; padding:0 14px; height:40px; color:var(--muted); }
        .search input { flex:1; border:0; background:none; font:inherit; font-size:13px; color:var(--ink); outline:none; min-width:0; }
        .search input::placeholder { color:#9aa4b6; }
        .topbar-right { margin-left:auto; display:flex; align-items:center; gap:14px; }
        .mode-pill { font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; padding:5px 9px; border-radius:7px; }
        .mode-vuln { background:#ffebe9; color:#cf222e; }
        .mode-secure { background:#e6f8ec; color:#0f7b3d; }
        .icon-btn { width:36px; height:36px; border-radius:50%; background:#fff; border:1px solid var(--line); display:grid; place-items:center; color:#7d8798; position:relative; }
        .icon-btn .dot { position:absolute; top:6px; right:7px; width:7px; height:7px; border-radius:50%; background:#f04438; border:1.5px solid #fff; }
        .who { display:flex; align-items:center; gap:9px; }
        .who .avatar { width:34px; height:34px; border-radius:50%; background:var(--brand-soft); color:var(--brand); display:grid; place-items:center; font-weight:700; font-size:12px; }
        .who .name { font-size:13px; font-weight:600; line-height:1.2; }
        .who .role { font-size:11px; color:var(--muted); }
        .chev { color:#9aa4b6; }

        .main-body { display:grid; grid-template-columns:minmax(0,1fr); min-height:0; flex:1; }
        .main-body.with-aside { grid-template-columns:minmax(0,1fr) 246px; }
        .content { padding:20px 22px 26px; min-width:0; }

        /* ---------- right panel ---------- */
        .panel { background:var(--navy); color:#dfe6fb; padding:20px 18px; display:flex; flex-direction:column; gap:14px; }
        .panel-cover { background:#fff; border-radius:12px; padding:12px; display:grid; place-items:center; }
        .panel-cover .cover { width:100%; max-width:132px; border-radius:6px; }
        .panel-title { font-size:15px; font-weight:600; color:#fff; text-align:center; line-height:1.3; }
        .panel-author { font-size:12px; color:#a8b6dd; text-align:center; margin-top:-8px; }
        .panel-stars { display:flex; align-items:center; justify-content:center; gap:2px; color:#ffb020; }
        .panel-stars .count { color:#a8b6dd; font-size:11px; margin-left:6px; }
        .stats { display:grid; grid-template-columns:repeat(3,1fr); text-align:center; border-top:1px solid rgba(255,255,255,.12); border-bottom:1px solid rgba(255,255,255,.12); padding:12px 0; }
        .stats .val { font-size:14px; font-weight:600; color:#fff; }
        .stats .lbl { font-size:10px; color:#93a1c9; margin-top:2px; }
        .panel-desc { font-size:11px; line-height:1.65; color:#a8b6dd; }
        .panel .btn { background:var(--brand); width:100%; justify-content:center; margin-top:auto; }

        /* ---------- sections ---------- */
        .section { margin-bottom:22px; }
        .section-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
        .section-head h2 { margin:0; font-size:16px; font-weight:700; letter-spacing:-.2px; }
        .see-all { display:inline-flex; align-items:center; gap:4px; background:var(--brand-soft); color:var(--brand); text-decoration:none; font-size:12px; font-weight:600; padding:6px 11px; border-radius:9px; }
        .book-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(168px,1fr)); gap:12px; }

        .book-card { background:#fff; border:1px solid var(--line); border-radius:14px; padding:10px; transition:transform .18s ease, box-shadow .18s ease; }
        .book-card:hover, .book-card:focus-within { transform:translateY(-4px); box-shadow:0 14px 28px rgba(17,34,74,.12); }
        .book-card .cover-wrap { position:relative; }
        .cover { width:100%; aspect-ratio:3/4; object-fit:cover; border-radius:8px; display:block; background:var(--chip); }
        .cover-fallback { display:grid; place-items:center; font-size:30px; font-weight:700; color:#fff; background:linear-gradient(140deg,#6b8cff,#2f6bff); }
        .book-card .heart {
            position:absolute; top:8px; left:8px; width:24px; height:24px; border-radius:50%;
            background:#fff; display:grid; place-items:center; color:#f04438; box-shadow:0 2px 6px rgba(15,30,70,.15);
            opacity:0; transition:opacity .18s ease;
        }
        .book-card:hover .heart, .book-card:focus-within .heart { opacity:1; }
        .book-card .fav-no { position:absolute; top:8px; right:8px; display:inline-flex; align-items:center; gap:3px; background:#fff; color:#3b4658; font-size:10px; font-weight:700; padding:3px 6px; border-radius:7px; box-shadow:0 2px 6px rgba(15,30,70,.15); }
        .book-card .fav-no .ico { width:11px; height:11px; color:#ffb020; }
        .book-card .book-title { margin:9px 2px 1px; font-size:12.5px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .book-card .book-author { margin:0 2px; font-size:11.5px; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

        .chips { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
        .chip { background:var(--chip); color:#67728a; font-size:12px; font-weight:500; padding:7px 14px; border-radius:999px; text-decoration:none; white-space:nowrap; }
        .chip.is-active { background:var(--brand); color:#fff; font-weight:600; }
        .chip:hover { color:var(--ink); }
        .chip.is-active:hover { color:#fff; }

        /* ---------- generic app classes (tabel, form, tombol) ---------- */
        .page-head { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
        .page-head h1 { margin:0; font-size:20px; letter-spacing:-.3px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:20px; }
        .card h2 { margin-top:0; font-size:16px; }
        .muted { color:var(--muted); font-size:12.5px; }
        .grid { display:grid; gap:14px; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); }
        .btn {
            display:inline-flex; align-items:center; gap:8px; padding:9px 16px; border-radius:10px; border:0; cursor:pointer;
            background:var(--brand); color:#fff; font:inherit; font-size:13px; font-weight:600; text-decoration:none;
        }
        .btn:hover { filter:brightness(.96); }
        .btn-danger { background:var(--danger); }
        .btn-plain { background:#fff; color:var(--body); border:1px solid var(--border); font-weight:500; }
        .btn-small { padding:6px 10px; font-size:12px; border-radius:8px; }
        .btn[aria-disabled="true"] { background:#aeb7c7; pointer-events:none; }
        .alert { border:1px solid #ffe08a; background:#fff8e1; border-radius:12px; padding:12px 14px; margin-bottom:16px; font-size:13px; }
        .alert-error { background:#ffefed; border-color:#fecdca; color:#b42318; }
        table { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; }
        th, td { text-align:left; padding:11px 14px; border-bottom:1px solid var(--line-soft); font-size:13px; vertical-align:top; }
        th { background:#fafbfe; font-weight:600; font-size:12px; color:var(--body); text-transform:uppercase; letter-spacing:.03em; }
        tr:last-child td { border-bottom:0; }
        form.stack label { display:block; margin-bottom:14px; font-size:13px; font-weight:600; color:var(--body); }
        form.stack input, form.stack select, form.stack textarea {
            display:block; width:100%; margin-top:6px; padding:10px 12px; border:1px solid var(--border);
            border-radius:10px; font:inherit; font-size:13px; font-weight:400; color:var(--ink); background:#fff;
        }
        form.stack input:focus, form.stack select:focus, form.stack textarea:focus { outline:2px solid var(--brand-soft); border-color:var(--brand); }
        .actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .actions form { margin:0; }
        .badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:600; background:var(--chip); color:var(--body); }
        footer { padding:14px 22px 20px; color:var(--muted); font-size:11.5px; }

        @media (max-width:1080px) {
            .main-body.with-aside { grid-template-columns:minmax(0,1fr); }
            .panel { display:none; }
            .book-grid { grid-template-columns:repeat(3,minmax(0,1fr)); }
        }
        @media (max-width:760px) {
            .shell { grid-template-columns:minmax(0,1fr); border-radius:0; margin:0; min-height:100vh; }
            .sidebar { flex-direction:row; flex-wrap:wrap; gap:8px; padding:12px; overflow-x:auto; }
            .sidebar .nav { flex-direction:row; gap:6px; flex-wrap:wrap; }
            .nav-sep, .sidebar-foot { display:none; }
            .book-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
    </style>
</head>
<body>
@php
    $mode = $mode ?? null;
    $isVuln = $mode === 'vuln';
    $prefix = $isVuln ? 'vuln' : 'secure';
    $vulnUser = session('vuln_user_id') ? session('vuln_user_name') : null;
    $loggedIn = $isVuln ? (bool) $vulnUser : auth()->check();
    $userName = $isVuln ? $vulnUser : (auth()->check() ? auth()->user()->nama : null);
    $userRole = $isVuln ? session('vuln_user_role') : (auth()->check() ? auth()->user()->role : null);
    $isAdmin = $userRole === 'admin';
    $words = $userName ? preg_split('/\s+/', trim($userName)) : [];
    $initials = $userName ? mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr($words[1], 0, 1) : '')) : '?';
    $modeLabel = $isVuln ? 'Mode Vulnerable' : 'Mode Secure';
    $homeUrl = url('/'.$prefix.'/dashboard');
@endphp
<div class="shell {{ $loggedIn ? '' : 'is-guest' }}">
    @if ($loggedIn)
        <aside class="sidebar">
            <a class="brand" href="{{ $homeUrl }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'book', 'class' => 'ico'])</span>
                BookBase
            </a>

            <nav class="nav">
                <a class="nav-item {{ request()->routeIs($prefix.'.dashboard') ? 'is-active' : '' }}" href="{{ $homeUrl }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'home'])</span> Discover
                </a>
                <a class="nav-item {{ request()->routeIs($prefix.'.buku.*') ? 'is-active' : '' }}" href="{{ url('/'.$prefix.'/buku') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'grid'])</span> Category
                </a>
                <a class="nav-item {{ request()->routeIs($prefix.'.peminjaman.*') ? 'is-active' : '' }}" href="{{ url('/'.$prefix.'/peminjaman') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'library'])</span> My Library
                </a>
                <a class="nav-item {{ request()->routeIs($prefix.'.profil') ? 'is-active' : '' }}" href="{{ url('/'.$prefix.'/profil') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'download'])</span> Download
                </a>
                <a class="nav-item" href="{{ url('/'.$prefix.'/buku') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'headphones'])</span> Audio Books
                </a>
                <a class="nav-item" href="{{ url('/'.$prefix.'/peminjaman') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'heart'])</span> Favourite
                </a>
                @if ($isAdmin)
                    <a class="nav-item {{ request()->routeIs($prefix.'.anggota.*') ? 'is-active' : '' }}" href="{{ url('/'.$prefix.'/anggota') }}">
                        <span class="nav-ico">@include('partials.icon', ['name' => 'users'])</span> Anggota
                    </a>
                @endif
            </nav>

            <div class="nav-sep"></div>

            <nav class="nav">
                <a class="nav-item" href="{{ url('/'.$prefix.'/profil') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'settings'])</span> Settings
                </a>
                <a class="nav-item" href="{{ url('/'.$prefix.'/buku') }}">
                    <span class="nav-ico">@include('partials.icon', ['name' => 'support'])</span> Support
                </a>
                <form method="POST" action="{{ url('/'.$prefix.'/logout') }}">
                    @csrf
                    <button class="nav-item" type="submit">
                        <span class="nav-ico">@include('partials.icon', ['name' => 'logout'])</span> Logout
                    </button>
                </form>
            </nav>

            <div class="sidebar-foot">
                {{ $modeLabel }} · data fiktif
                @if (config('security.enable_vuln_routes'))
                    <br><a href="{{ url('/'.($isVuln ? 'secure' : 'vuln').'/login') }}">Pindah ke mode {{ $isVuln ? 'Secure' : 'Vulnerable' }}</a>
                @endif
            </div>
        </aside>
    @endif

    <div class="main">
        <div class="topbar">
            @if ($loggedIn)
                <form class="search" method="GET" action="{{ url('/'.$prefix.'/buku') }}" role="search">
                    @include('partials.icon', ['name' => 'search'])
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search your favourite books" aria-label="Cari buku">
                </form>
            @else
                <span class="brand" style="font-size:15px">
                    <span class="brand-mark">@include('partials.icon', ['name' => 'book', 'class' => 'ico'])</span>
                    BookBase
                </span>
            @endif

            <div class="topbar-right">
                <span class="mode-pill {{ $isVuln ? 'mode-vuln' : 'mode-secure' }}">{{ $modeLabel }}</span>
                @if ($loggedIn)
                    <span class="icon-btn" aria-hidden="true">
                        @include('partials.icon', ['name' => 'bell'])
                        <span class="dot"></span>
                    </span>
                    <span class="who">
                        <span class="avatar">{{ $initials }}</span>
                        <span>
                            <span class="name">{{ $userName }}</span><br>
                            <span class="role">{{ $userRole }}</span>
                        </span>
                        @include('partials.icon', ['name' => 'chevron-down', 'class' => 'ico chev'])
                    </span>
                @endif
            </div>
        </div>

        @php($hasAside = trim($__env->yieldContent('aside')) !== '')
        <div class="main-body {{ $hasAside ? 'with-aside' : '' }}">
            <div class="content">
                @if (session('status'))
                    <div class="alert">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-error">{{ session('error') }}</div>
                @endif
                @yield('content')
            </div>
            @if ($hasAside)
                <aside class="panel">@yield('aside')</aside>
            @endif
        </div>
    </div>
</div>
<script src="{{ asset('js/confirm.js') }}" defer></script>
</body>
</html>
