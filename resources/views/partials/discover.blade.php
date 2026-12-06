{{-- Halaman Discover. Dipakai 1:1 oleh mode vuln dan secure. --}}
<div class="section">
    <div class="section-head">
        <h2>Recommended</h2>
        <a class="see-all" href="{{ url('/'.$prefix.'/buku') }}">
            See All @include('partials.icon', ['name' => 'chevron-right', 'class' => 'ico'])
        </a>
    </div>
    <div class="book-grid">
        @foreach ($buku->take(4) as $item)
            <article class="book-card">
                <div class="cover-wrap">@include('partials.sampul', ['item' => $item])</div>
                <p class="book-title" title="{{ $item->judul }}">{{ $item->judul }}</p>
                <p class="book-author">{{ $item->penulis }}</p>
            </article>
        @endforeach
    </div>
</div>

<div class="section">
    <div class="section-head">
        <h2>Categories</h2>
        <span class="icon-btn" aria-hidden="true">@include('partials.icon', ['name' => 'filter'])</span>
    </div>
    <div class="chips">
        <a class="chip is-active" href="{{ url('/'.$prefix.'/buku') }}">All</a>
        @foreach (['Sci-Fi', 'Fantasy', 'Drama', 'Business', 'Education', 'Geography'] as $kategori)
            <a class="chip" href="{{ url('/'.$prefix.'/buku') }}">{{ $kategori }}</a>
        @endforeach
    </div>
    <div class="book-grid">
        @foreach ($buku->slice(1, 4) as $item)
            <article class="book-card">
                <div class="cover-wrap">
                    @include('partials.sampul', ['item' => $item])
                    <span class="heart">@include('partials.icon', ['name' => 'heart', 'class' => 'ico'])</span>
                    <span class="fav-no">@include('partials.icon', ['name' => 'star', 'class' => 'ico']) {{ $item->peminjaman_count }}</span>
                </div>
                <p class="book-title" title="{{ $item->judul }}">{{ $item->judul }}</p>
                <p class="book-author">{{ $item->penulis }}</p>
            </article>
        @endforeach
    </div>
</div>
