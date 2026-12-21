@extends('layouts.app')

@section('title', 'Laporan Saya — SKENA')

{{-- PBI-18 Manajemen Laporan (FR-24): daftar laporan milik pengguna dan statusnya. --}}
@php
    use App\Models\Report;
    $tabs = [null => 'Semua'] + Report::STATUS_LABELS;
@endphp

@section('content')
<div class="pt-2 pb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
    <div>
        <div class="text-label-sm text-primary tracking-widest uppercase">LAPORAN &amp; PENGADUAN</div>
        <h1 class="mt-2.5 m-0 text-headline-lg">Laporan Saya</h1>
        <p class="mt-2.5 text-body-md text-on-surface-muted">
            Pantau laporan yang kamu kirim tentang jasa, portofolio, atau ulasan yang bermasalah.
        </p>
    </div>

    <a href="{{ route('reports.create') }}" class="h-11 px-[22px] rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center gap-1.5 self-start sm:self-auto">
        <span class="msr" style="font-size:18px" aria-hidden="true">flag</span>
        Buat Laporan
    </a>
</div>

<nav class="flex flex-wrap gap-2 mb-5" aria-label="Saring status laporan">
    @foreach($tabs as $key => $label)
        @php $on = ($status ?? null) === ($key ?: null); @endphp
        <a href="{{ route('reports.index', array_filter(['status' => $key])) }}"
           class="h-10 px-4 rounded-full text-[14px] font-semibold inline-flex items-center {{ $on ? 'bg-primary text-white' : 'bg-white border border-border text-on-surface hover:border-secondary' }}"
           @if($on) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
</nav>

@if(session('success'))
    <div class="mb-4 p-4 rounded-xl bg-success-container text-on-success-container">
        {{ session('success') }}
    </div>
@endif

@if($reports->isEmpty())
    <div class="min-h-[300px] bg-white border border-border rounded-3xl flex flex-col items-center justify-center text-center gap-2.5 p-8">
        <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center">
            <span class="msr" style="font-size:30px" aria-hidden="true">flag</span>
        </span>

        @if($status)
            <div class="mt-2 text-[18px] font-semibold">
                Tidak ada laporan berstatus {{ Report::STATUS_LABELS[$status] ?? $status }}
            </div>
            <a href="{{ route('reports.index') }}" class="mt-1 text-[14px] font-semibold text-primary hover:text-primary-hover">
                Tampilkan semua laporan
            </a>
        @else
            <div class="mt-2 text-[18px] font-semibold">Belum ada laporan</div>
            <p class="max-w-[320px] text-[14px] text-on-surface-muted">
                Temukan jasa, portofolio, atau ulasan yang melanggar aturan? Laporkan agar admin bisa menindaklanjutinya.
            </p>
            <a href="{{ route('reports.create') }}" class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center">
                Buat Laporan
            </a>
        @endif
    </div>
@else
    <ul class="flex flex-col gap-3">
        @foreach($reports as $r)
            <li class="bg-white border border-border rounded-3xl shadow-card p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <span class="w-11 h-11 rounded-full bg-tint text-primary grid place-items-center shrink-0">
                        <span class="msr" aria-hidden="true">flag</span>
                    </span>

                    <a href="{{ route('reports.show', $r) }}" class="min-w-0 flex-1 hover:opacity-80">
                        <span class="block text-[13px] text-on-surface-muted">
                            {{ $r->code }} · {{ $r->type_label }} #{{ $r->content_id }} ·
                            {{ $r->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                        </span>

                        <span class="block mt-0.5 text-[16px] font-semibold break-words">
                            {{ $r->reason }}
                        </span>
                    </a>

                    <span class="h-8 px-3.5 rounded-full text-[13px] font-bold inline-flex items-center gap-1.5 self-start sm:self-auto {{ $r->status_tone }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
                        {{ $r->status_label }}
                    </span>
                </div>

                @if($r->isEditableBy(auth()->user()))
                    <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-border">
                        <a href="{{ route('reports.edit', $r) }}" class="h-9 px-4 rounded-full border border-border text-[13px] font-semibold inline-flex items-center hover:border-secondary">
                            Edit
                        </a>

                        <form action="{{ route('reports.destroy', $r) }}" method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="h-9 px-4 rounded-full border border-error text-error text-[13px] font-semibold hover:bg-error-container">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="mt-6">
        {{ $reports->links() }}
    </div>
@endif
@endsection