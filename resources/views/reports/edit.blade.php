@extends('layouts.app')

@section('title', 'Ubah Laporan ' . $report->code . ' — SKENA')

{{-- PBI-18: pelapor mengubah laporan selama masih berstatus Baru. --}}
@section('content')
<div class="pt-2 pb-8 max-w-[720px]">
    <a href="{{ route('reports.show', $report) }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-on-surface-muted hover:text-primary mb-4">
        <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>
        Detail Laporan
    </a>

    <div class="text-label-sm text-primary tracking-widest uppercase">
        UBAH LAPORAN · {{ $report->code }}
    </div>

    <h1 class="mt-2.5 m-0 text-headline-lg">Ubah Laporan</h1>

    <p class="mt-2.5 text-body-md text-on-surface-muted">
        Laporan masih bisa diubah selama admin belum mulai memprosesnya.
    </p>

    <form method="POST" action="{{ route('reports.update', $report) }}" class="mt-6 bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-5">
        @csrf
        @method('PUT')

        @include('reports._form')

        <div class="flex flex-wrap justify-end gap-2.5 pt-1">
            <a href="{{ route('reports.show', $report) }}" class="h-12 px-6 rounded-full border border-border bg-white text-on-surface text-[14px] font-bold inline-flex items-center">
                Batal
            </a>

            <button type="submit" class="h-12 px-6 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection