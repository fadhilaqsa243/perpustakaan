@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Daftar — Mode Secure')

@section('content')
    <div class="card" style="max-width:480px;margin:0 auto">
        <h2>Daftar Anggota</h2>
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif
        <form class="stack" method="POST" action="{{ route('secure.register.store') }}">
            @csrf
            <label>Nama
                <input type="text" name="nama" value="{{ old('nama') }}" required>
            </label>
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" required>
            </label>
            <label>No. Telepon
                <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" required>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <label>Konfirmasi Password
                <input type="password" name="password_confirmation" required>
            </label>
            <button class="btn" type="submit">Daftar</button>
        </form>
        <p class="muted">Sudah punya akun? <a href="{{ route('secure.login') }}">Masuk</a></p>
    </div>
@endsection
