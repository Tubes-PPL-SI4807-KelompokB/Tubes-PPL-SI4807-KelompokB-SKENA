@extends('layouts.app')

@section('title', 'Wishlist Saya – SKENA')

@section('content')
<div class="browse-head">
    <div>
        <div class="kicker">Wishlist</div>
        <h1>Wishlist Saya</h1>
        <p>Jasa yang kamu simpan beserta catatan pribadimu. Hanya kamu yang bisa melihat daftar ini.</p>
    </div>
    <a class="btn-primary" href="{{ route('home') }}">Jelajahi Jasa</a>
</div>

<form class="browse-bar subbar" method="GET" action="{{ route('favorites.index') }}" role="search">
    <label class="search">
        <span class="sr-only">Cari di wishlist</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari di wishlist…">
        <svg class="ic"><use href="#i-search"/></svg>
    </label>
    <label class="pill sort">
        <span class="sr-only">Kategori</span>
        <select name="category">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->nama_kategori }}</option>
            @endforeach
        </select>
        <span class="chev"><svg class="ic sm"><use href="#i-down"/></svg></span>
    </label>
    <label class="pill sort">
        <span class="sr-only">Urutkan</span>
        <select name="urut">
            <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
            <option value="lama" @selected($sort === 'lama')>Terlama</option>
        </select>
        <span class="chev"><svg class="ic sm"><use href="#i-down"/></svg></span>
    </label>
    <button class="btn-line" type="submit">Terapkan</button>
</form>

@if($favorites->isEmpty())
    <div class="empty">
        <b>Wishlist masih kosong</b>
        Simpan jasa yang menarik agar mudah dibuka kembali.
        <div><a class="btn-primary" href="{{ route('home') }}">Jelajahi Jasa</a></div>
    </div>
@else
    <section class="browse-results">
        <div class="grid-cards">
            @foreach($favorites as $favorite)
                @if($favorite->service)
                    @php $service = $favorite->service; @endphp
                    <article class="card">
                        <div class="thumb">
                            <img src="{{ asset('images/dashboard/' . \App\Http\Controllers\SearchController::imageFor($service->category?->nama_kategori)) }}" alt="{{ $service->judul }}" loading="lazy">
                            <form method="POST" action="{{ route('favorites.destroy', $favorite) }}" onsubmit="return confirm('Hapus {{ addslashes($service->judul) }} dari wishlist?')">
                                @csrf @method('DELETE')
                                <button class="heart" type="submit" aria-pressed="true" aria-label="Hapus {{ $service->judul }} dari wishlist">
                                    <svg class="ic sm"><use href="#i-heart"/></svg>
                                </button>
                            </form>
                        </div>
                        <div class="meta">
                            <span class="cat">{{ $service->category?->nama_kategori ?? 'Jasa' }}</span>
                            <span class="rate">Belum ada ulasan</span>
                        </div>
                        <h3>{{ $service->judul }}</h3>
                        <div class="prov"><i>{{ mb_substr($service->provider?->name ?? 'S', 0, 1) }}</i>{{ $service->provider?->name ?? 'Penyedia SKENA' }}</div>
                        <p class="favorite-description">{{ $service->deskripsi }}</p>
                        <div class="buy">
                            <div><small>Mulai dari</small><b>{{ $service->formatted_harga }}</b></div>
                            <a class="btn-tint" href="{{ route('services.show', $service) }}">Lihat Jasa <svg class="ic xs"><use href="#i-right"/></svg></a>
                        </div>
                        <form class="favorite-note" method="POST" action="{{ route('favorites.update', $favorite) }}">
                            @csrf @method('PATCH')
                            <label for="note-{{ $favorite->id }}">Catatan pribadi</label>
                            <textarea id="note-{{ $favorite->id }}" name="note" maxlength="500" rows="3" placeholder="Tambahkan catatan untuk dirimu sendiri">{{ old('note', $favorite->note) }}</textarea>
                            @error('note', 'favorite')
                                <p class="text-danger">{{ $message }}</p>
                            @enderror
                            <button class="btn-line" type="submit">Simpan Catatan</button>
                        </form>
                    </article>
                @endif
            @endforeach
        </div>
        <div class="mt-8">{{ $favorites->links() }}</div>
    </section>
@endif
@endsection
