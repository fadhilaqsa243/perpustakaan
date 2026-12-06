@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Peminjaman — Mode Vulnerable')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $lihatSemua ? 'Semua Peminjaman' : 'Peminjaman Saya' }}</h1>
            @if ($lihatSemua)
                <p class="muted" style="margin:4px 0 0">Anda login sebagai admin — seluruh peminjaman anggota ditampilkan.</p>
            @endif
        </div>
        <a class="btn" href="{{ route('vuln.peminjaman.create') }}">Pinjam Buku</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Buku</th>
                <th>Anggota</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
                <th>Catatan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($peminjaman as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td>{{ $item->buku?->judul }}</td>
                    <td>{{ $item->anggota?->nama }}</td>
                    <td>{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                    <td><span class="badge">{{ $item->status }}</span></td>
                    <td>{!! $item->catatan !!}</td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-plain btn-small" href="{{ route('vuln.peminjaman.show', $item->id) }}">Detail</a>
                            @if (session('vuln_user_role') === 'admin')
                                @if ($item->status === 'dipinjam')
                                    <form method="POST" action="{{ route('vuln.peminjaman.kembalikan', $item->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-plain btn-small" type="submit">Kembalikan</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('vuln.peminjaman.destroy', $item->id) }}" data-confirm="Hapus peminjaman ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Belum ada peminjaman.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
