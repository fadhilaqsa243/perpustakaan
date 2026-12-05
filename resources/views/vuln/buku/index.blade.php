@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Buku — Mode Vulnerable')

@section('content')
    <div class="page-head">
        <h1>Daftar Buku</h1>
        @if (session('vuln_user_role') === 'admin')
            <a class="btn" href="{{ route('vuln.buku.create') }}">Tambah Buku</a>
        @endif
    </div>

    <form method="GET" action="{{ route('vuln.buku.index') }}" class="actions" style="margin-bottom:16px">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari judul atau penulis" style="flex:1;padding:8px 10px;border:1px solid var(--border);border-radius:6px">
        <button class="btn btn-plain" type="submit">Cari</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Stok</th>
                @if (session('vuln_user_role') === 'admin')
                    <th>Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($buku as $item)
                <tr>
                    <td>{{ $item->kode_buku }}</td>
                    <td>{{ $item->judul }}</td>
                    <td>{{ $item->penulis }}</td>
                    <td>{{ $item->stok }}</td>
                    @if (session('vuln_user_role') === 'admin')
                        <td>
                            <div class="actions">
                                <a class="btn btn-plain btn-small" href="{{ route('vuln.buku.edit', $item->id) }}">Edit</a>
                                <form method="POST" action="{{ route('vuln.buku.destroy', $item->id) }}" onsubmit="return confirm('Hapus buku ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada buku.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
