@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Anggota — Mode Secure')

@section('content')
    <div class="page-head">
        <h1>Daftar Anggota</h1>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>No. Telepon</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($anggota as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->email }}</td>
                    <td>{{ $aes->tryDecrypt($item->no_telepon) ?? '[Data tidak terenkripsi / legacy]' }}</td>
                    <td><span class="badge">{{ $item->role }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada anggota.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
