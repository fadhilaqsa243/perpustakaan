@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Dashboard — Mode Secure')

@section('content')
    <div class="page-head">
        <h1>Dashboard</h1>
    </div>

    <div class="card">
        <p>Selamat datang, <strong>{{ auth()->user()->nama }}</strong> ({{ auth()->user()->role }}).</p>
        <div class="actions">
            <a class="btn btn-plain" href="{{ route('secure.buku.index') }}">Daftar Buku</a>
            <a class="btn btn-plain" href="{{ route('secure.peminjaman.index') }}">Peminjaman</a>
        </div>
    </div>
@endsection
