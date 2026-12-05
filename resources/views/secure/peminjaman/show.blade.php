@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Detail Peminjaman #'.$peminjaman->id.' — Mode Secure')

@section('content')
    <div class="page-head">
        <h1>Detail Peminjaman #{{ $peminjaman->id }}</h1>
        <a class="btn btn-plain" href="{{ route('secure.peminjaman.index') }}">Kembali</a>
    </div>

    <div class="card">
        <table>
            <tbody>
                <tr><th style="width:200px">Peminjam</th><td>{{ $peminjaman->anggota?->nama }}</td></tr>
                <tr><th>No. Telepon</th><td>{{ $aes->tryDecrypt($peminjaman->anggota?->no_telepon) ?? '[Data tidak terenkripsi / legacy]' }}</td></tr>
                <tr><th>Buku</th><td>{{ $peminjaman->buku?->judul }}</td></tr>
                <tr><th>Tanggal Pinjam</th><td>{{ $peminjaman->tanggal_pinjam?->format('d/m/Y') }}</td></tr>
                <tr><th>Tanggal Kembali</th><td>{{ $peminjaman->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td></tr>
                <tr><th>Status</th><td><span class="badge">{{ $peminjaman->status }}</span></td></tr>
                <tr><th>Catatan</th><td>{{ $peminjaman->catatan }}</td></tr>
            </tbody>
        </table>
    </div>
@endsection
