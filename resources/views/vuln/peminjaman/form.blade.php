@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Pinjam Buku — Mode Vulnerable')

@section('content')
    <div class="card" style="max-width:520px">
        <h2>Pinjam Buku</h2>
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif
        <form class="stack" method="POST" action="{{ route('vuln.peminjaman.store') }}">
            @csrf
            <label>Buku
                <select name="buku_id" required>
                    @foreach ($buku as $item)
                        <option value="{{ $item->id }}">{{ $item->judul }} (stok {{ $item->stok }})</option>
                    @endforeach
                </select>
            </label>
            <label>Catatan
                <textarea name="catatan" rows="3">{{ old('catatan') }}</textarea>
            </label>
            <div class="actions">
                <button class="btn" type="submit">Simpan</button>
                <a class="btn btn-plain" href="{{ route('vuln.peminjaman.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
