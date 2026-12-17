@extends('layouts.app')
@section('title', 'Buat Laporan — SKENA')

{{-- PBI-18 Manajemen Laporan (FR-24): pengguna melaporkan jasa, portofolio, atau ulasan bermasalah. --}}
@section('content')
<div class="pt-2 pb-8 max-w-[720px]">
    <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-on-surface-muted hover:text-primary mb-4">
        <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>Laporan Saya
    </a>
    <div class="text-label-sm text-primary tracking-widest uppercase">LAPORAN BARU</div>
    <h1 class="mt-2.5 m-0 text-headline-lg">Laporkan Konten</h1>
    <p class="mt-2.5 text-body-md text-on-surface-muted">Admin akan meninjau laporanmu dan memberi kabar lewat notifikasi. Identitasmu tidak ditampilkan ke pemilik konten.</p>

    <form method="POST" action="{{ route('reports.store') }}" class="mt-6 bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-5">
        @csrf
        @include('reports._form')
        <div class="flex flex-wrap justify-end gap-2.5 pt-1">
            <a href="{{ route('reports.index') }}" class="h-12 px-6 rounded-full border border-border bg-white text-on-surface text-[14px] font-bold inline-flex items-center">Batal</a>
            <button type="submit" class="h-12 px-6 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center gap-1.5" data-loading="Mengirim…">
                <span class="msr" style="font-size:18px" aria-hidden="true">flag</span>Kirim Laporan
            </button>
        </div>
    </form>
</div>
@endsection
