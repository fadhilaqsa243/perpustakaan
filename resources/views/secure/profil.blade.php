@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Profil — Mode Secure')

@section('content')
    <div class="page-head">
        <h1>Profil Saya</h1>
    </div>

    <div class="card" style="max-width:520px">
        <table>
            <tbody>
                <tr><th style="width:160px">Nama</th><td>{{ $anggota->nama }}</td></tr>
                <tr><th>Email</th><td>{{ $anggota->email }}</td></tr>
                <tr><th>No. Telepon</th><td>{{ $aes->tryDecrypt($anggota->no_telepon) ?? '[Data tidak terenkripsi / legacy]' }}</td></tr>
                <tr><th>Role</th><td><span class="badge">{{ $anggota->role }}</span></td></tr>
            </tbody>
        </table>

        <form class="stack" method="POST" action="{{ route('secure.profil.update') }}" style="margin-top:16px">
            @csrf
            @method('PATCH')
            <label>Perbarui No. Telepon
                <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" required>
            </label>
            <button class="btn" type="submit">Simpan</button>
        </form>
    </div>
@endsection
