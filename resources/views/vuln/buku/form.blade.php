@extends('layouts.app', ['mode' => 'vuln'])

@section('title', ($buku ? 'Edit' : 'Tambah').' Buku — Mode Vulnerable')

@section('content')
    <div class="card" style="max-width:520px">
        <h2>{{ $buku ? 'Edit Buku' : 'Tambah Buku' }}</h2>
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif
        <form class="stack" method="POST" action="{{ $buku ? route('vuln.buku.update', $buku->id) : route('vuln.buku.store') }}">
            @csrf
            @if ($buku)
                @method('PUT')
            @endif
            <label>Kode Buku
                <input type="text" name="kode_buku" value="{{ old('kode_buku', $buku->kode_buku ?? '') }}" required>
            </label>
            <label>Judul
                <input type="text" name="judul" value="{{ old('judul', $buku->judul ?? '') }}" required>
            </label>
            <label>Penulis
                <input type="text" name="penulis" value="{{ old('penulis', $buku->penulis ?? '') }}" required>
            </label>
            <label>Stok
                <input type="number" name="stok" min="0" value="{{ old('stok', $buku->stok ?? 1) }}" required>
            </label>
            <div class="actions">
                <button class="btn" type="submit">Simpan</button>
                <a class="btn btn-plain" href="{{ route('vuln.buku.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
