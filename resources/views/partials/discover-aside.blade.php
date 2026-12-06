{{-- Panel kanan (buku unggulan). Dipakai 1:1 oleh mode vuln dan secure. --}}
@php($bukuTerpilih = $terpilih ?? $buku->first())
<div class="panel-cover">@include('partials.sampul', ['item' => $bukuTerpilih])</div>
<p class="panel-title">{{ $bukuTerpilih->judul }}</p>
<p class="panel-author">{{ $bukuTerpilih->penulis }}</p>
<div class="panel-stars" aria-label="Rating 4 dari 5">
    @for ($i = 0; $i < 4; $i++)
        @include('partials.icon', ['name' => 'star', 'class' => 'ico'])
    @endfor
    <span class="count">{{ $bukuTerpilih->peminjaman_count }}</span>
</div>
<div class="stats">
    <div>
        <div class="val">{{ $bukuTerpilih->stok }}</div>
        <div class="lbl">Stok</div>
    </div>
    <div>
        <div class="val">{{ $bukuTerpilih->peminjaman_count }}</div>
        <div class="lbl">Dipinjam</div>
    </div>
    <div>
        <div class="val">{{ $bukuTerpilih->kode_buku }}</div>
        <div class="lbl">Kode</div>
    </div>
</div>
<p class="panel-desc">
    {{ $bukuTerpilih->judul }} karya {{ $bukuTerpilih->penulis }} tersedia di koleksi BookBase.
    Tersisa {{ $bukuTerpilih->stok }} eksemplar dan sudah dipinjam {{ $bukuTerpilih->peminjaman_count }} kali.
    Ajukan peminjaman untuk membaca edisi ini.
</p>
<a class="btn" href="{{ url('/'.$prefix.'/peminjaman/create') }}">
    Read Now @include('partials.icon', ['name' => 'book-open'])
</a>
