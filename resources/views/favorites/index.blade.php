@extends('layouts.app')

@section('title', 'Wishlist | SKENA')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Wishlist Jasa</h1>
            <p class="mt-1 text-sm text-muted">Jasa yang kamu simpan beserta catatan pribadimu.</p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex h-11 items-center rounded-[10px] bg-primary px-5 text-sm font-semibold text-white">Cari jasa</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-[12px] border border-[#A7E1C8] bg-[#E3F4EC] px-4 py-3 text-sm text-[#0B6B47]" role="status">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('favorites.index') }}" class="mb-6 grid gap-3 rounded-[16px] border border-line bg-white p-4 sm:grid-cols-[1fr_220px_auto]">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold text-ink">Cari favorit</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau deskripsi jasa"
                   class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
        </label>
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold text-ink">Kategori</span>
            <select name="category" class="h-11 w-full rounded-[10px] border border-[#8A93A8] px-3 text-sm text-ink">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->nama_kategori }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="mt-auto h-11 rounded-[10px] border border-[#8A93A8] bg-white px-5 text-sm font-semibold text-ink">Terapkan</button>
    </form>

    @if ($favorites->isEmpty())
        <div class="rounded-[16px] border border-line bg-white px-6 py-14 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-primary-soft text-primary">
                <span class="material-symbols-rounded">favorite</span>
            </div>
            <h2 class="text-lg font-bold text-ink">Belum ada jasa di wishlist</h2>
            <p class="mt-1 text-sm text-muted">Jelajahi katalog dan simpan jasa yang ingin kamu gunakan nanti.</p>
            <a href="{{ route('home') }}" class="mt-5 inline-flex h-11 items-center rounded-[10px] bg-primary px-5 text-sm font-semibold text-white">Jelajahi jasa</a>
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($favorites as $favorite)
                @php $service = $favorite->service; @endphp
                @if ($service)
                    <article class="rounded-[16px] border border-line bg-white p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                @if ($service->category)
                                    <span class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary-dark">{{ $service->category->nama_kategori }}</span>
                                @endif
                                <h2 class="mt-3 text-lg font-bold text-ink">{{ $service->judul }}</h2>
                            </div>
                            <span class="whitespace-nowrap text-sm font-bold text-primary">{{ $service->formatted_harga }}</span>
                        </div>
                        <p class="mt-3 line-clamp-2 text-sm text-muted">{{ $service->deskripsi }}</p>
                        @if ($service->provider)
                            <p class="mt-3 text-xs text-muted">oleh {{ $service->provider->name }} · {{ $service->durasi_label }}</p>
                        @endif

                        <form method="POST" action="{{ route('favorites.update', $favorite) }}" class="mt-5">
                            @csrf
                            @method('PATCH')
                            <label for="note-{{ $favorite->id }}" class="mb-1.5 block text-xs font-semibold text-ink">Catatan pribadi</label>
                            <textarea id="note-{{ $favorite->id }}" name="note" rows="2" maxlength="500"
                                      class="w-full rounded-[10px] border border-[#8A93A8] px-3 py-2 text-sm text-ink"
                                      placeholder="Tambahkan catatan untuk dirimu sendiri">{{ old('note', $favorite->note) }}</textarea>
                            @error('note', 'favorite')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                            <div class="mt-3 flex items-center justify-between">
                                <button type="submit" class="h-11 rounded-[10px] border border-primary px-4 text-sm font-semibold text-primary-dark">Simpan catatan</button>
                                <button type="button"
                                        onclick="if (confirm('Hapus {{ addslashes($service->judul) }} dari wishlist?')) { this.closest('article').querySelector('[data-delete-form]').submit(); }"
                                        class="h-11 rounded-[10px] px-3 text-sm font-semibold text-danger">Hapus</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('favorites.destroy', $favorite) }}" data-delete-form class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    </article>
                @endif
            @endforeach
        </div>
        <div class="mt-6">{{ $favorites->links() }}</div>
    @endif
</div>
@endsection
