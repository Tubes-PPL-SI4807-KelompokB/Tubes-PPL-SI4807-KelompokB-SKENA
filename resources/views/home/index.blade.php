@extends('layouts.app')
@section('title', 'Jelajahi Jasa – SKENA')

{{-- FR-25 Jelajahi Jasa: halaman katalog, isinya fokus ke daftar jasa --}}
@section('content')
@php
    $authUser = auth()->user();
    $currentFilters = [
        'q' => $q ?: null,
        'kategori' => $cat,
        'urut' => $sort !== 'terbaru' ? $sort : null,
        'kategori_id' => $categoryId,
        'harga_min' => $minPrice,
        'harga_max' => $maxPrice,
        'rating_min' => $minRating,
        'durasi' => $duration ?: null,
    ];
    $link = fn (array $over = []) => route('home', array_filter(
        array_merge($currentFilters, $over),
        fn ($value) => $value !== null && $value !== ''
    ));
    $filtered = $q !== '' || $cat || $categoryId || $minPrice !== null || $maxPrice !== null || $minRating || $duration !== '';
    $activeFilters = [];
    if ($categoryName) $activeFilters[] = 'Kategori: ' . $categoryName;
    if ($minPrice !== null) $activeFilters[] = 'Harga min. Rp' . number_format($minPrice, 0, ',', '.');
    if ($maxPrice !== null) $activeFilters[] = 'Harga maks. Rp' . number_format($maxPrice, 0, ',', '.');
    if ($minRating) $activeFilters[] = 'Rating min. ' . $minRating;
    if ($duration !== '') $activeFilters[] = 'Durasi: ' . $duration;
    $savedSearchErrors = $errors->getBag('savedSearch');
@endphp

@if($ratingUnavailable)
    <div class="mx-auto mt-4 max-w-7xl px-4 text-sm text-muted sm:px-6" role="status">
        Filter dan urutan rating belum tersedia karena modul ulasan belum terpasang di branch ini.
    </div>
@endif

{{-- JUDUL --}}
<div class="browse-head">
    <div>
        <div class="kicker">Jelajahi Jasa</div>
        <h1>Semua Jasa Mahasiswa</h1>
        <p>{{ $total }} jasa dari mahasiswa terverifikasi, siap membantu tugas dan kebutuhan kuliahmu.</p>
    </div>
</div>

{{-- BARIS KONTROL (menempel di bawah header) --}}
<form class="browse-bar subbar" method="GET" action="{{ route('home') }}" role="search">
    @if($cat)<input type="hidden" name="kategori" value="{{ $cat }}">@endif
    @foreach(['kategori_id' => $categoryId, 'durasi' => $duration] as $filterName => $filterValue)
        @if($filterValue !== null && $filterValue !== '')
            <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
        @endif
    @endforeach
    <label class="search">
        <span class="sr-only">Cari jasa</span>
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari jasa… (misal: PPT Skripsi)" enterkeyhint="search">
        <svg class="ic"><use href="#i-search"/></svg>
    </label>
    <label class="pill sort">
        <span class="sr-only">Urutkan</span>
        <select name="urut" onchange="this.form.requestSubmit()">
            @foreach($sorts as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <span class="chev"><svg class="ic sm"><use href="#i-down"/></svg></span>
    </label>
    <nav class="chips" aria-label="Kategori jasa">
        <a class="tab" href="{{ $link(['kategori' => null, 'kategori_id' => null]) }}" @if(!$cat && !$categoryId) aria-current="true" @endif>Semua <span>{{ $total }}</span></a>
        @foreach($categories as $slug => $label)
            <a class="tab" href="{{ $link(['kategori' => $slug, 'kategori_id' => null]) }}" @if($cat === $slug && !$categoryId) aria-current="true" @endif>{{ $label }} <span>{{ $counts[$slug] ?? 0 }}</span></a>
        @endforeach
    </nav>
    <fieldset class="price-filter">
        <legend class="sr-only">Filter harga dan rating</legend>
        <label>
            <span>Harga min.</span>
            <input type="number" name="harga_min" value="{{ $minPrice }}" min="0" step="1000" inputmode="numeric" placeholder="Rp0">
        </label>
        <label>
            <span>Harga maks.</span>
            <input type="number" name="harga_max" value="{{ $maxPrice }}" min="0" step="1000" inputmode="numeric" placeholder="Tanpa batas">
        </label>
        <label>
            <span>Rating min.</span>
            <select name="rating_min">
                <option value="">Semua</option>
                @foreach(range(1, 5) as $star)
                    <option value="{{ $star }}" @selected($minRating === $star)>{{ $star }} ke atas</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-line">Terapkan Filter</button>
    </fieldset>
</form>

@if($activeFilters)
    <div class="mx-auto mt-4 flex max-w-7xl flex-wrap items-center gap-2 px-4 text-sm text-muted sm:px-6" role="status">
        <span class="font-semibold text-ink">Filter diterapkan:</span>
        @foreach($activeFilters as $activeFilter)
            <span class="rounded-full bg-primary-soft px-3 py-1 text-primary-dark">{{ $activeFilter }}</span>
        @endforeach
    </div>
@endif

@if($authUser)
    <div class="result-line">
        <h2>Filter pencarian</h2>
        <button type="button" class="btn-line" onclick="document.getElementById('saveSearchDialog').hidden=false">
            <span class="msr">bookmark</span> Simpan Pencarian
        </button>
    </div>
    <div class="dialog-wrap" id="saveSearchDialog" @if(!$savedSearchErrors->any()) hidden @endif>
        <form class="dialog" method="POST" action="{{ route('saved-searches.store') }}">
            @csrf
            <span class="di"><span class="msr">bookmark</span></span>
            <h2>Simpan Pencarian</h2>
            <p>Simpan kata kunci dan filter agar dapat dipakai lagi.</p>
            <label>
                <span class="sr-only">Nama pencarian</span>
                <input class="input" type="text" name="name" value="{{ old('name', $q ?: 'Pencarian jasa') }}" maxlength="150" required>
            </label>
            <input type="hidden" name="keyword" value="{{ $q }}">
            <input type="hidden" name="filters[category_id]" value="{{ $categoryId }}">
            <input type="hidden" name="filters[category_slug]" value="{{ $cat }}">
            <input type="hidden" name="filters[min_price]" value="{{ $minPrice }}">
            <input type="hidden" name="filters[max_price]" value="{{ $maxPrice }}">
            <input type="hidden" name="filters[min_rating]" value="{{ $minRating }}">
            <input type="hidden" name="filters[duration]" value="{{ $duration }}">
            <input type="hidden" name="filters[sort]" value="{{ $sort }}">
            @foreach($savedSearchErrors->all() as $error)
                <p class="text-danger">{{ $error }}</p>
            @endforeach
            <div class="acts">
                <button type="button" class="btn-line" onclick="document.getElementById('saveSearchDialog').hidden=true">Batal</button>
                <button type="submit" class="btn-primary">Simpan Pencarian</button>
            </div>
        </form>
    </div>
@endif

{{-- HASIL --}}
<section class="browse-results" aria-labelledby="resultTitle">
    <div class="result-line">
        <h2 id="resultTitle">
            @if($q !== '')
                {{ $services->count() }} hasil untuk “{{ $q }}”@if($cat) di {{ $categories[$cat] }}@endif
            @elseif($cat)
                {{ $services->count() }} jasa {{ $categories[$cat] }}
            @else
                {{ $services->count() }} jasa tersedia
            @endif
        </h2>
        @if($filtered)
            <a href="{{ route('home') }}" class="clear"><span class="msr">close</span>Hapus filter</a>
        @endif
    </div>

    @if($services->isEmpty())
        <div class="empty">
            <b>Belum ada jasa yang cocok</b>
            Coba kata kunci lain atau lihat semua kategori.
            <div><a class="btn-primary" href="{{ route('home') }}">Lihat Semua Jasa</a></div>
        </div>
    @else
        <div class="grid-cards">
            @foreach($services as $s)
                <article class="card">
                    <div class="thumb">
                        <img src="{{ asset('images/dashboard/' . $s['img']) }}" alt="{{ $s['title'] }}" loading="lazy">
                        <span class="badge-pill {{ $s['hot'] ? 'hot' : '' }}">{{ $s['badge'] }}</span>
                        @auth
                            @if($s['favoriteId'])
                                <form method="POST" action="{{ route('favorites.destroy', $s['favoriteId']) }}"
                                      onsubmit="return confirm('Hapus jasa ini dari wishlist?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="heart" aria-pressed="true" aria-label="Hapus {{ $s['title'] }} dari wishlist">
                                        <svg class="ic sm"><use href="#i-heart"/></svg>
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('favorites.store') }}">
                                    @csrf
                                    <input type="hidden" name="service_id" value="{{ $s['id'] }}">
                                    <button type="submit" class="heart" aria-pressed="false" aria-label="Simpan {{ $s['title'] }} ke wishlist">
                                        <svg class="ic sm"><use href="#i-heart"/></svg>
                                    </button>
                                </form>
                            @endif
                        @else
                            <a class="heart" href="{{ route('login') }}" aria-label="Masuk untuk menyimpan {{ $s['title'] }} ke wishlist">
                                <svg class="ic sm"><use href="#i-heart"/></svg>
                            </a>
                        @endauth
                    </div>
                    <div class="meta">
                        <span class="cat">{{ $s['cat'] }}</span>
                        @if($s['rating'])
                            <span class="rate"><svg class="ic xs fill"><use href="#i-star"/></svg>{{ $s['rating'] }} <span>({{ $s['reviews'] }})</span></span>
                        @else
                            <span class="rate"><span>Belum ada ulasan</span></span>
                        @endif
                    </div>
                    <h3><a href="{{ route('services.show', $s['id']) }}">{{ $s['title'] }}</a></h3>
                    <div class="prov"><i>{{ mb_substr($s['provider'], 0, 1) }}</i>{{ $s['provider'] }}</div>
                    <div class="buy">
                        <div><small>{{ $s['priceLabel'] }}</small><b>{{ $s['price'] }}@if($s['unit'])<em>{{ $s['unit'] }}</em>@endif</b></div>
                        @if($authUser && $authUser->id === $s['providerId'])
                            <span class="btn-tint" aria-disabled="true" title="Ini jasa milikmu">Jasa Kamu</span>
                        @else
                            {{-- Tamu diarahkan ke login lalu kembali ke form request --}}
                            <a class="btn-tint" href="{{ $s['orderUrl'] }}" aria-label="Pesan {{ $s['title'] }}">Pesan <svg class="ic xs"><use href="#i-right"/></svg></a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $services->links() }}</div>
    @endif
</section>

@guest
    <section class="cta">
        <h2>Punya keahlian, atau butuh bantuan tugas?</h2>
        <p>Daftar gratis dan mulai bertransaksi dengan sesama mahasiswa.</p>
        <div class="hero-actions">
            <a class="btn-white" href="{{ route('register') }}">Daftar Sekarang <span class="go"><svg class="ic sm"><use href="#i-right"/></svg></span></a>
            <a class="btn-ghost" href="{{ route('login') }}">Masuk</a>
        </div>
    </section>
@endguest
@endsection
