@extends('layouts.app')

@section('title', $service->judul . ' | SKENA')

{{-- FR-26 Detail Jasa: ringkasan jasa, portofolio, ulasan, dan tombol pesan. --}}

@section('content')
@php $panel = 'bg-white border border-border rounded-3xl p-6 shadow-card'; @endphp
<div class="mt-6 grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 items-start">
    <div class="flex flex-col gap-6">
        <section class="{{ $panel }}">
            <img src="{{ asset('images/dashboard/' . \App\Http\Controllers\SearchController::imageFor($service->category?->nama_kategori)) }}"
                 alt="" class="w-full h-[260px] object-cover rounded-[18px]">
            <span class="mt-5 inline-block px-3 py-1 rounded-full bg-tint text-primary text-[13px] font-semibold">{{ $service->category?->nama_kategori ?? 'Jasa' }}</span>
            <h1 class="mt-3 text-[28px] leading-[1.2] font-bold">{{ $service->judul }}</h1>
            <p class="mt-1.5 text-[14px] text-on-surface-muted">
                {{ $service->provider?->name ?? 'Penyedia SKENA' }}@if($service->provider?->major) · {{ $service->provider->major }}@endif
                · @if($reviewCount) ★ {{ number_format((float) $average, 1) }} ({{ $reviewCount }} ulasan) @else Belum ada ulasan @endif
            </p>
            <p class="mt-5 text-[15px] leading-relaxed whitespace-pre-line break-words">{{ $service->deskripsi }}</p>
        </section>

        <section class="{{ $panel }}" aria-labelledby="portfolioTitle">
            <h2 id="portfolioTitle" class="text-[18px] font-bold">Portofolio</h2>
            @forelse($portfolios as $portfolio)
                <div class="mt-4 pt-4 border-t border-border">
                    <div class="text-[15px] font-semibold">{{ $portfolio->title }}</div>
                    @if($portfolio->description)<p class="mt-1 text-[14px] text-on-surface-muted break-words">{{ $portfolio->description }}</p>@endif
                    @if($portfolio->proof_url)<a href="{{ $portfolio->proof_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-[14px] font-semibold text-primary">Lihat bukti karya</a>@endif
                </div>
            @empty
                <p class="mt-3 text-[14px] text-on-surface-muted">Penyedia belum menambahkan portofolio untuk jasa ini.</p>
            @endforelse
        </section>

        <section class="{{ $panel }}" aria-labelledby="reviewTitle">
            <h2 id="reviewTitle" class="text-[18px] font-bold">Ulasan</h2>
            @forelse($reviews as $review)
                <div class="mt-4 pt-4 border-t border-border">
                    <div class="text-[14px] font-semibold">{{ $review->reviewer?->name ?? 'Pengguna' }} · ★ {{ $review->rating }}</div>
                    @if($review->comment)<p class="mt-1 text-[14px] text-on-surface-muted break-words">{{ $review->comment }}</p>@endif
                </div>
            @empty
                <p class="mt-3 text-[14px] text-on-surface-muted">Belum ada ulasan untuk jasa ini.</p>
            @endforelse
        </section>
    </div>

    <aside class="{{ $panel }}">
        <div class="text-[13px] text-on-surface-muted">Mulai dari</div>
        <div class="text-[32px] font-bold">{{ $service->harga_label }}</div>
        <div class="mt-1 text-[14px] text-on-surface-muted">Waktu pengerjaan {{ $service->durasi_label }} · {{ (int) $service->maks_revisi === 0 ? 'Tanpa revisi' : 'Termasuk ' . (int) $service->maks_revisi . ' kali revisi' }}</div>
        @if($isOwner)
            <a href="{{ route('services.edit', $service) }}" class="mt-5 h-11 w-full rounded-full border border-border grid place-items-center text-[14px] font-semibold">Ubah Jasa Kamu</a>
        @else
            <a href="{{ route('requests.create', ['service_id' => $service->id]) }}" class="mt-5 h-11 w-full rounded-full bg-primary text-white grid place-items-center text-[14px] font-semibold">Ajukan Request</a>
            @guest
                <a href="{{ route('login') }}" class="mt-2.5 h-11 w-full rounded-full border border-border grid place-items-center text-[14px] font-semibold">Masuk untuk Menyimpan</a>
            @elseif($favoriteId)
                <form method="POST" action="{{ route('favorites.destroy', $favoriteId) }}" class="mt-2.5" onsubmit="return confirm('Hapus jasa ini dari wishlist?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="h-11 w-full rounded-full border border-border text-[14px] font-semibold">Hapus dari Wishlist</button>
                </form>
            @else
                <form method="POST" action="{{ route('favorites.store') }}" class="mt-2.5">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">
                    <button type="submit" class="h-11 w-full rounded-full border border-border text-[14px] font-semibold">Simpan ke Wishlist</button>
                </form>
            @endguest
        @endif
    </aside>
</div>
@endsection
