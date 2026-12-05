@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Masuk — Mode Secure')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto">
        <h2>Masuk</h2>
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        <form class="stack" method="POST" action="{{ route('secure.login.attempt') }}">
            @csrf
            <label>Email
                <input type="text" name="email" value="{{ old('email') }}" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button class="btn" type="submit">Masuk</button>
        </form>
        <p class="muted">Belum punya akun? <a href="{{ route('secure.register') }}">Daftar</a></p>
    </div>
@endsection
