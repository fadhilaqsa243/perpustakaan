@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Dashboard — Mode Vulnerable')

@section('content')
    <div class="page-head">
        <h1>Dashboard</h1>
    </div>

    <div class="card">
        <p>Selamat datang, <strong>{{ session('vuln_user_name') }}</strong> ({{ session('vuln_user_role') }}).</p>
        <div class="actions">
            <a class="btn btn-plain" href="{{ route('vuln.buku.index') }}">Daftar Buku</a>
            <a class="btn btn-plain" href="{{ route('vuln.peminjaman.index') }}">Peminjaman</a>
        </div>
    </div>
@endsection
