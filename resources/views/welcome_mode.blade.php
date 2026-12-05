@extends('layouts.app')

@section('title', 'Pilih Mode — Perpustakaan Mini')

@section('content')
    <h1>Pilih Mode</h1>
    <p class="muted">Satu aplikasi, dua implementasi. Bandingkan perilaku sebelum dan sesudah perbaikan.</p>

    @if (! config('security.enable_vuln_routes'))
        <div class="alert">
            Route <code>/vuln/*</code> nonaktif (<code>ENABLE_VULN_ROUTES=false</code>). Mode vulnerable hanya untuk localhost.
        </div>
    @endif

    <div class="grid" style="margin-top:16px">
        <div class="card">
            <h2>Mode Vulnerable</h2>
            <p class="muted">Sengaja memiliki celah SQL Injection, Stored XSS, IDOR, dan penyimpanan plaintext. Hanya untuk demonstrasi di localhost.</p>
            @if (config('security.enable_vuln_routes'))
                <a class="btn btn-danger" href="{{ url('/vuln/login') }}">Masuk Mode Vulnerable</a>
            @else
                <a class="btn btn-danger" href="{{ url('/vuln/login') }}" aria-disabled="true">Nonaktif</a>
            @endif
        </div>
        <div class="card">
            <h2>Mode Secure</h2>
            <p class="muted">Implementasi aman: password hash + salt, AES-256-GCM, anti-SQLi, anti-XSS, dan proteksi IDOR.</p>
            <a class="btn" href="{{ url('/secure/login') }}">Masuk Mode Secure</a>
        </div>
    </div>
@endsection
