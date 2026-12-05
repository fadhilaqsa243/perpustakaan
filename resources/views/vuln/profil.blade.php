@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Profil — Mode Vulnerable')

@section('content')
    <div class="page-head">
        <h1>Profil Saya</h1>
    </div>

    <div class="card" style="max-width:520px">
        <table>
            <tbody>
                <tr><th style="width:160px">Nama</th><td>{{ $anggota->nama }}</td></tr>
                <tr><th>Email</th><td>{{ $anggota->email }}</td></tr>
                <tr><th>No. Telepon</th><td>{{ $anggota->no_telepon }}</td></tr>
                <tr><th>Role</th><td><span class="badge">{{ $anggota->role }}</span></td></tr>
            </tbody>
        </table>

        <form class="stack" method="POST" action="{{ route('vuln.profil.update') }}" style="margin-top:16px">
            @csrf
            @method('PATCH')
            <label>Perbarui No. Telepon
                <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" required>
            </label>
            <button class="btn" type="submit">Simpan</button>
        </form>
    </div>
@endsection
