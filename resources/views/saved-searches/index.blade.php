@extends('layouts.app')

@section('title', 'Pencarian Tersimpan | SKENA')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">Pencarian Tersimpan</h1>
        <p class="mt-1 text-sm text-muted">Simpan kombinasi kata kunci dan filter agar mudah dipakai kembali.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-[12px] border border-[#A7E1C8] bg-[#E3F4EC] px-4 py-3 text-sm text-[#0B6B47]" role="status">{{ session('success') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <section>
            @if ($savedSearches->isEmpty())
                <div class="rounded-[16px] border border-line bg-white px-6 py-14 text-center">
                    <h2 class="text-lg font-bold text-ink">Belum ada pencarian tersimpan</h2>
                    <p class="mt-1 text-sm text-muted">Tambahkan pencarian beserta filter pada formulir di samping.</p>
                </div>
            @else
                <div class="grid gap-4">
                    @foreach ($savedSearches as $savedSearch)
                        @php $filters = $savedSearch->filters ?? []; @endphp
                        <article class="rounded-[16px] border border-line bg-white p-6">
                            @php
                                $searchUrl = route('home', array_filter([
                                    'q' => $savedSearch->keyword,
                                    'kategori_id' => $filters['category_id'] ?? null,
                                    'harga_min' => $filters['min_price'] ?? null,
                                    'harga_max' => $filters['max_price'] ?? null,
                                    'rating_min' => $filters['min_rating'] ?? null,
                                    'durasi' => $filters['duration'] ?? null,
                                ], fn ($value) => $value !== null && $value !== ''));
                            @endphp
                            <a href="{{ $searchUrl }}" class="mb-4 inline-flex h-11 items-center gap-2 rounded-[10px] bg-primary px-5 text-sm font-semibold text-white">
                                <span class="material-symbols-rounded text-base">search</span>
                                Cari jasa dengan kriteria ini
                            </a>
                            <form method="POST" action="{{ route('saved-searches.update', $savedSearch) }}">
                                @csrf
                                @method('PATCH')
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Nama pencarian</span>
                                        <input name="name" value="{{ old('name', $savedSearch->name) }}" maxlength="150" required
                                               class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Kata kunci</span>
                                        <input name="keyword" value="{{ old('keyword', $savedSearch->keyword) }}" maxlength="255"
                                               class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                    </label>
                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Kategori</span>
                                        <select name="filters[category_id]" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                            <option value="">Semua kategori</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->nama_kategori }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Durasi</span>
                                        <input name="filters[duration]" value="{{ $filters['duration'] ?? '' }}" maxlength="100"
                                               class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                    </label>
                                </div>
                                <div class="mt-4 flex flex-wrap items-end gap-3">
                                    <label class="block flex-1">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Harga minimum</span>
                                        <input type="number" name="filters[min_price]" value="{{ $filters['min_price'] ?? '' }}" min="0"
                                               class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                    </label>
                                    <label class="block flex-1">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Harga maksimum</span>
                                        <input type="number" name="filters[max_price]" value="{{ $filters['max_price'] ?? '' }}" min="0"
                                               class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                    </label>
                                    <label class="block w-32">
                                        <span class="mb-1.5 block text-xs font-semibold text-ink">Rating min.</span>
                                        <select name="filters[min_rating]" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                                            <option value="">Semua</option>
                                            @for ($rating = 1; $rating <= 5; $rating++)
                                                <option value="{{ $rating }}" @selected((int) ($filters['min_rating'] ?? 0) === $rating)>{{ $rating }}+</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <button type="submit" class="h-11 rounded-[10px] bg-primary px-5 text-sm font-semibold text-white">Simpan perubahan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('saved-searches.destroy', $savedSearch) }}" class="mt-3 text-right"
                                  onsubmit="return confirm('Hapus pencarian {{ addslashes($savedSearch->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="h-11 rounded-[10px] px-3 text-sm font-semibold text-danger">Hapus pencarian</button>
                            </form>
                        </article>
                    @endforeach
                </div>
                <div class="mt-6">{{ $savedSearches->links() }}</div>
            @endif
        </section>

        <aside class="h-fit rounded-[16px] border border-line bg-[#F7F8FD] p-6">
            <h2 class="text-lg font-bold text-ink">Tambah pencarian baru</h2>
            <form method="POST" action="{{ route('saved-searches.store') }}" class="mt-4 space-y-4">
                @csrf
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink">Nama pencarian</span>
                    <input name="name" value="{{ old('name') }}" maxlength="150" required
                           class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink" placeholder="Contoh: Desain untuk UKM">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink">Kata kunci</span>
                    <input name="keyword" value="{{ old('keyword') }}" maxlength="255"
                           class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink" placeholder="PPT, SQL, edit video">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink">Kategori</span>
                    <select name="filters[category_id]" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink">Harga min.</span>
                        <input type="number" name="filters[min_price]" min="0" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink">Harga maks.</span>
                        <input type="number" name="filters[max_price]" min="0" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm">
                    </label>
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink">Rating minimum</span>
                    <select name="filters[min_rating]" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                        <option value="">Semua rating</option>
                        @for ($rating = 1; $rating <= 5; $rating++)
                            <option value="{{ $rating }}">{{ $rating }}+</option>
                        @endfor
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink">Durasi</span>
                    <input name="filters[duration]" maxlength="100" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink" placeholder="Contoh: 2 hari">
                </label>
                @foreach ($errors->getBag('savedSearch')->all() as $error)
                    <p class="text-xs text-danger">{{ $error }}</p>
                @endforeach
                <button type="submit" class="h-11 w-full rounded-[10px] bg-primary px-5 text-sm font-semibold text-white">Simpan pencarian</button>
            </form>
        </aside>
    </div>
</div>
@endsection
