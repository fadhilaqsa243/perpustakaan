{{-- Sampul buku + fallback inisial kalau kolom sampul kosong. --}}
@if ($item->sampul)
    <img class="cover" src="{{ asset($item->sampul) }}" alt="Sampul {{ $item->judul }}" loading="lazy">
@else
    <div class="cover cover-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->judul, 0, 1)) }}</div>
@endif
