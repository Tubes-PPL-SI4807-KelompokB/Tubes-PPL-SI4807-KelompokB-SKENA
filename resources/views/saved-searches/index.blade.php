@extends('layouts.app')

@section('title', 'Pencarian Tersimpan – SKENA')

@section('content')
<div class="browse-head">
    <div>
        <div class="kicker">Pencarian</div>
        <h1>Pencarian Tersimpan</h1>
        <p>Simpan kata kunci dan filter agar bisa dipakai kembali dengan cepat.</p>
    </div>
</div>

<form class="browse-bar subbar" method="GET" action="{{ route('saved-searches.index') }}" role="search">
    <label class="search">
        <span class="sr-only">Cari pencarian tersimpan</span>
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari pencarian…">
        <svg class="ic"><use href="#i-search"/></svg>
    </label>
    <label class="pill sort">
        <span class="sr-only">Urutkan</span>
        <select name="urut">
            <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
            <option value="lama" @selected($sort === 'lama')>Terlama</option>
            <option value="nama" @selected($sort === 'nama')>Nama A-Z</option>
        </select>
        <span class="chev"><svg class="ic sm"><use href="#i-down"/></svg></span>
    </label>
    <button class="btn-line" type="submit">Terapkan</button>
</form>

@if($savedSearches->isEmpty())
    <div class="empty">
        <b>Belum ada pencarian tersimpan</b>
        Jelajahi jasa, lalu simpan kata kunci dan filter pilihanmu.
        <div><a class="btn-primary" href="{{ route('home') }}">Jelajahi Jasa</a></div>
    </div>
@else
    <section class="browse-results">
        <div class="saved-search-grid">
            @foreach($savedSearches as $savedSearch)
                @php
                    $filters = $savedSearch->filters ?? [];
                    $searchUrl = route('home', array_filter([
                        'q' => $savedSearch->keyword,
                        'kategori' => $filters['category_slug'] ?? null,
                        'kategori_id' => $filters['category_id'] ?? null,
                        'harga_min' => $filters['min_price'] ?? null,
                        'harga_max' => $filters['max_price'] ?? null,
                        'rating_min' => $filters['min_rating'] ?? null,
                        'durasi' => $filters['duration'] ?? null,
                        'urut' => $filters['sort'] ?? null,
                    ], fn ($value) => $value !== null && $value !== ''));
                @endphp
                <article class="saved-search-card">
                    <span class="di"><span class="msr" aria-hidden="true">search</span></span>
                    <div class="saved-search-content">
                        <h2>{{ $savedSearch->name }}</h2>
                        <p>{{ $savedSearch->keyword ? '“'.$savedSearch->keyword.'”' : 'Tanpa kata kunci' }}</p>
                        <small>Diperbarui {{ $savedSearch->updated_at?->diffForHumans() }}</small>
                    </div>
                    <div class="saved-search-actions">
                        <a class="btn-primary" href="{{ $searchUrl }}">Cari Lagi</a>
                        <form method="POST" action="{{ route('saved-searches.destroy', $savedSearch) }}" onsubmit="return confirm('Hapus pencarian {{ addslashes($savedSearch->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn-line" type="submit"><svg class="ic xs"><use href="#i-trash"/></svg> Hapus</button>
                        </form>
                    </div>
                    <details class="saved-search-edit">
                        <summary><span class="msr" aria-hidden="true">edit</span> Ubah pencarian</summary>
                        <form method="POST" action="{{ route('saved-searches.update', $savedSearch) }}">
                            @csrf @method('PATCH')
                            <label>
                                <span>Nama pencarian</span>
                                <input name="name" value="{{ old('name', $savedSearch->name) }}" maxlength="150" required>
                            </label>
                            <label>
                                <span>Kata kunci</span>
                                <input name="keyword" value="{{ old('keyword', $savedSearch->keyword) }}" maxlength="255">
                            </label>
                            <label>
                                <span>Kategori</span>
                                <input type="hidden" name="filters[category_slug]" value="{{ $filters['category_slug'] ?? '' }}">
                                <select name="filters[category_id]">
                                    <option value="">Semua kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->nama_kategori }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <input type="hidden" name="filters[sort]" value="{{ $filters['sort'] ?? 'terbaru' }}">
                            <div class="saved-search-prices">
                                <label>
                                    <span>Harga minimum</span>
                                    <input type="number" name="filters[min_price]" value="{{ $filters['min_price'] ?? '' }}" min="0">
                                </label>
                                <label>
                                    <span>Harga maksimum</span>
                                    <input type="number" name="filters[max_price]" value="{{ $filters['max_price'] ?? '' }}" min="0">
                                </label>
                            </div>
                            <label>
                                <span>Rating minimum</span>
                                <select name="filters[min_rating]">
                                    <option value="">Semua rating</option>
                                    @for($rating = 1; $rating <= 5; $rating++)
                                        <option value="{{ $rating }}" @selected((int) ($filters['min_rating'] ?? 0) === $rating)>{{ $rating }}+</option>
                                    @endfor
                                </select>
                            </label>
                            <label>
                                <span>Durasi</span>
                                <input name="filters[duration]" value="{{ $filters['duration'] ?? '' }}" maxlength="100" placeholder="Contoh: 2 hari">
                            </label>
                            @foreach($errors->getBag('savedSearch')->all() as $error)
                                <p class="text-danger">{{ $error }}</p>
                            @endforeach
                            <button class="btn-primary" type="submit">Simpan Perubahan</button>
                        </form>
                    </details>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $savedSearches->links() }}</div>
    </section>
@endif
@endsection
