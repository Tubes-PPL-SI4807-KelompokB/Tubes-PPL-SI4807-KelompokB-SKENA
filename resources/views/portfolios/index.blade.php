@extends('layouts.app')
@section('title', 'Portofolio — SKENA')

{{--
    PBI-06 Manajemen Portfolio — sesuai Claude Design "PBI-06 Portofolio":
    p06-1 daftar portofolio (cari, filter, switch tampil), p06-3 modal hapus + keadaan kosong.
    Form tambah/ubah (p06-2) ada di portfolios/form.
--}}

@php
    $kicker = 'text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary';
    $ibtn   = 'w-9 h-9 rounded-full border border-border bg-white grid place-items-center';
@endphp

@section('content')
<div x-data="{ del: null }" @keydown.escape.window="del = null">

    {{-- Toolbar: cari, filter, tambah --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('portfolios.index') }}" role="search"
              class="h-11 w-full md:w-80 px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">
            <span class="msr text-on-surface-muted" aria-hidden="true">search</span>
            <label for="portfolioSearch" class="sr-only">Cari portofolio</label>
            <input id="portfolioSearch" type="search" name="q" value="{{ $search }}" placeholder="Cari portofolio…"
                   class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px] text-on-surface placeholder:text-on-surface-muted">
            @if($filter !== 'semua')<input type="hidden" name="status" value="{{ $filter }}">@endif
        </form>
        <nav class="flex gap-2 md:ml-auto max-w-full overflow-x-auto" aria-label="Filter status portofolio">
            @foreach(\App\Models\Portfolio::FILTERS as $key => $label)
                <a href="{{ route('portfolios.index', array_filter(['status' => $key === 'semua' ? null : $key, 'q' => $search ?: null])) }}"
                   class="h-11 px-5 rounded-full border text-[14px] font-semibold whitespace-nowrap flex items-center {{ $filter === $key ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}"
                   @if($filter === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <a href="{{ route('portfolios.create') }}"
           class="h-11 px-[22px] w-full md:w-auto justify-center rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-bold whitespace-nowrap">
            <span class="msr" aria-hidden="true">add</span>Tambah Portofolio
        </a>
    </div>

    {{-- Judul --}}
    <div class="pt-10 pb-8">
        <div class="{{ $kicker }}">PORTOFOLIO</div>
        <h1 class="mt-2.5 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">Portofolio Saya</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">
            Contoh hasil kerja yang tampil di detail jasa.@if($total) {{ $total }} portofolio · {{ $visible }} tampil.@endif
        </p>
    </div>

    @if($portfolios->isEmpty())
        {{-- p06-3: keadaan kosong --}}
        <div class="min-h-[420px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px" aria-hidden="true">{{ $total ? 'search_off' : 'folder_open' }}</span></span>
            @if($total)
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Tidak ada portofolio yang cocok</div>
                <p class="max-w-[300px] text-[14px] leading-normal text-on-surface-muted">Coba kata kunci lain atau tampilkan semua status.</p>
                <a href="{{ route('portfolios.index') }}" class="h-11 px-[22px] mt-2.5 rounded-full border border-border bg-white text-on-surface flex items-center text-[14px] font-bold">Tampilkan Semua Portofolio</a>
            @else
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada portofolio</div>
                <p class="max-w-[300px] text-[14px] leading-normal text-on-surface-muted">Tambahkan contoh hasil kerja agar pencari jasa lebih yakin memesan.</p>
                <a href="{{ route('portfolios.create') }}" class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-bold"><span class="msr" aria-hidden="true">add</span>Tambah Portofolio</a>
            @endif
        </div>
    @else
        {{-- p06-1: kartu portofolio --}}
        <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-[18px]" role="list">
            @foreach($portfolios as $p)
                @php($on = $p->isVisible())
                <li class="bg-white border border-border rounded-3xl p-3 shadow-card transition duration-[250ms] ease-out hover:-translate-y-[3px] hover:shadow-card-hover flex flex-col gap-2.5 min-w-0 {{ $on ? '' : 'opacity-[.72]' }}">
                    <a href="{{ $p->proof_url }}" target="_blank" rel="noopener noreferrer"
                       class="relative h-40 rounded-[18px] grid place-items-center overflow-hidden text-on-surface-muted"
                       style="background:repeating-linear-gradient(135deg,#E3ECF4 0 8px,#EDF3F8 8px 16px)"
                       aria-label="Buka bukti portofolio {{ $p->title }} (tab baru)">
                        @if($p->is_image)
                            <img src="{{ $p->file_url }}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                        @else
                            <span class="msr" style="font-size:36px" aria-hidden="true">{{ $p->kind === 'berkas' ? 'description' : 'link' }}</span>
                        @endif
                        @unless($on)<span class="absolute top-3 left-3 h-[26px] px-3 rounded-full bg-white text-on-surface-muted text-[11px] leading-[26px] font-bold tracking-[0.06em]">DISEMBUNYIKAN</span>@endunless
                    </a>
                    <div class="px-1.5 pt-1 flex flex-col gap-2.5 flex-1">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-6 px-2.5 rounded-full bg-tint text-[#346284] text-[13px] leading-6 truncate">{{ $p->service?->judul ?? 'Jasa' }}</span>
                            <span class="ml-auto flex items-center gap-1 text-[13px] text-on-surface-muted whitespace-nowrap">
                                <span class="msr" style="font-size:16px" aria-hidden="true">{{ $p->kind === 'berkas' ? 'attach_file' : 'link' }}</span>{{ $p->kind === 'berkas' ? 'Berkas' : 'Tautan' }}
                            </span>
                        </div>
                        <h2 class="text-[16px] leading-[1.3] font-semibold min-h-[42px] line-clamp-2 break-words">{{ $p->title }}</h2>
                        <div class="mt-auto flex items-center gap-2 pt-3 border-t border-border">
                            <form method="POST" action="{{ route('portfolios.status', $p) }}" class="flex items-center gap-2 min-w-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="switch" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="Tampilkan {{ $p->title }} di detail jasa"></button>
                                <span class="text-[13px] font-semibold text-on-surface-variant truncate">{{ $on ? 'Tampil' : 'Disembunyikan' }}</span>
                            </form>
                            <div class="ml-auto flex-none flex gap-1.5">
                                <a href="{{ route('portfolios.edit', $p) }}" class="{{ $ibtn }} text-on-surface hover:border-secondary" aria-label="Ubah {{ $p->title }}"><span class="msr" style="font-size:18px" aria-hidden="true">edit</span></a>
                                <button type="button" class="{{ $ibtn }} text-on-error-container hover:bg-error-container" aria-label="Hapus {{ $p->title }}"
                                        @click="del = @js(['name' => $p->title, 'url' => route('portfolios.destroy', $p)])"><span class="msr" style="font-size:18px" aria-hidden="true">delete</span></button>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($portfolios->hasPages())
            <nav class="flex flex-wrap justify-between items-center gap-3 mt-8 text-[13px] text-on-surface-muted" aria-label="Halaman">
                <span>Menampilkan {{ $portfolios->count() }} dari {{ $portfolios->total() }} portofolio</span>
                <div class="flex gap-1.5">
                    @foreach(range(1, $portfolios->lastPage()) as $pg)
                        @if($pg === $portfolios->currentPage())
                            <span class="w-11 h-11 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $pg }}</span>
                        @else
                            <a href="{{ $portfolios->url($pg) }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary">{{ $pg }}</a>
                        @endif
                    @endforeach
                </div>
            </nav>
        @endif
    @endif

    {{-- p06-3: modal konfirmasi hapus --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="del = null">
        <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delPfTitle" aria-describedby="delPfDesc"
             class="w-full max-w-[420px] bg-white rounded-3xl p-7 flex flex-col gap-2.5" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)">
            <span class="w-[52px] h-[52px] rounded-full bg-error-container text-on-error-container grid place-items-center"><span class="msr" style="font-size:26px" aria-hidden="true">delete</span></span>
            <h3 id="delPfTitle" class="mt-2.5 text-[20px] leading-[1.3] font-bold break-words">Hapus portofolio "<span x-text="del?.name"></span>"?</h3>
            <p id="delPfDesc" class="text-[14px] leading-normal text-on-surface-muted">Portofolio akan hilang dari detail jasa terkait. Berkas yang sudah diunduh orang lain tidak ikut terhapus.</p>
            <form method="POST" :action="del?.url" class="grid grid-cols-2 gap-2.5 mt-3.5">
                @csrf @method('DELETE')
                <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="del = null">Batal</button>
                <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menghapus…">Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection
