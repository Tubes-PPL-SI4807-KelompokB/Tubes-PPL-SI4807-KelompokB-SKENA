@extends('layouts.app')

@section('title', $portfolio->judul . ' - Portfolio SKENA')

@section('content')
@php
    $isOwner = auth()->check() && (int) auth()->id() === (int) $portfolio->provider_id;
@endphp
<div class="max-w-3xl mx-auto space-y-6">

    <!-- Header & Back -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('portfolios.index') }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium inline-flex items-center gap-1 mb-1">
                &larr; Kembali ke Kelola Portfolio
            </a>
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $portfolio->judul }}</h1>
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $portfolio->status_tampil ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                    {{ $portfolio->status_tampil ? 'Ditampilkan' : 'Disembunyikan' }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Oleh <strong>{{ $portfolio->provider?->name ?? 'Penyedia Jasa' }}</strong>
                &bull; {{ $portfolio->media_type }}
                &bull; {{ $portfolio->created_at->format('d M Y') }}
            </p>
        </div>

        @if ($isOwner)
            <div class="flex items-center gap-2">
                <a href="{{ route('portfolios.edit', $portfolio) }}"
                   class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Edit Karya
                </a>
                <form action="{{ route('portfolios.destroy', $portfolio) }}" method="POST" onsubmit="return confirm('Hapus karya ini dari portofolio?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-xl transition">
                        Hapus
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Preview Media -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        @if ($portfolio->isImage() && $portfolio->file_url)
            <div class="bg-slate-100 flex items-center justify-center max-h-[460px] overflow-hidden">
                <img src="{{ $portfolio->file_url }}" alt="{{ $portfolio->judul }}" class="w-full h-full object-contain max-h-[460px]">
            </div>
        @elseif ($portfolio->file_url)
            <div class="p-10 bg-slate-50 border-b border-slate-100 flex flex-col items-center justify-center text-center gap-3">
                <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">
                    {{ $portfolio->media_type }}
                </span>
                <p class="text-sm font-medium text-slate-700 break-all max-w-lg">{{ $portfolio->berkas_tautan }}</p>
                <a href="{{ $portfolio->file_url }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Buka Berkas / Tautan &rarr;
                </a>
            </div>
        @else
            <div class="p-10 bg-slate-50 border-b border-slate-100 text-center text-xs text-slate-400">
                Belum ada berkas atau tautan yang dilampirkan pada karya ini.
            </div>
        @endif

        <div class="p-6 space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-1.5">Deskripsi Karya</h3>
                <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                    {{ $portfolio->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                </p>
            </div>

            @if ($portfolio->service)
                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-medium text-slate-400 block">Ditautkan ke Jasa</span>
                        <span class="text-sm font-bold text-slate-800">{{ $portfolio->service->judul }}</span>
                        <span class="text-xs text-blue-600 font-semibold ml-2">{{ $portfolio->service->formatted_harga }}</span>
                    </div>
                    <a href="{{ route('services.show', $portfolio->service) }}"
                       class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                        Lihat Detail Jasa &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
