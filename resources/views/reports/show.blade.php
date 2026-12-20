@extends('layouts.app')

@section('title', 'Laporan ' . $report->code . ' — SKENA')

{{-- PBI-18: detail laporan milik pengguna, status penanganan, dan aksi ubah/tarik selama masih Baru. --}}
@php
    use App\Models\Report;
    $editable = $report->isEditableBy(auth()->user());
    $stepKeys = Report::STATUSES;
    $current  = array_search($report->state, $stepKeys, true);
@endphp

@section('content')
<div x-data="{ del: false }" @keydown.escape.window="del = false">
    <div class="pt-2 pb-6 max-w-[860px]">
        <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-on-surface-muted hover:text-primary mb-4">
            <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>
            Laporan Saya
        </a>

        <div class="text-label-sm text-primary tracking-widest uppercase">
            DETAIL LAPORAN · {{ $report->code }}
        </div>

        <div class="mt-2.5 flex flex-wrap items-center gap-3">
            <h1 class="m-0 text-headline-lg break-words">{{ $report->reason }}</h1>
            <span class="h-8 px-3.5 rounded-full text-[13px] font-bold inline-flex items-center gap-1.5 {{ $report->status_tone }}">
                <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
                {{ $report->status_label }}
            </span>
        </div>
    </div>

    <div class="max-w-[860px] flex flex-col gap-5">
        <ol class="bg-white border border-border rounded-3xl shadow-card p-5 sm:p-6 grid grid-cols-3 gap-2" aria-label="Tahap penanganan">
            @foreach(Report::STATUS_LABELS as $key => $label)
                @php $i = array_search($key, $stepKeys, true); @endphp
                <li class="flex flex-col items-center gap-1.5 text-center" @if($i === $current) aria-current="step" @endif>
                    <span class="w-9 h-9 rounded-full grid place-items-center text-[14px] font-bold {{ $i < $current ? 'bg-primary text-white' : ($i === $current ? 'bg-tint-strong text-primary-hover ring-2 ring-primary' : 'bg-surface text-on-surface-muted') }}">
                        @if($i < $current)
                            <span class="msr" style="font-size:18px" aria-hidden="true">check</span>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>
                    <span class="text-[13px] font-semibold {{ $i <= $current ? 'text-on-surface' : 'text-on-surface-muted' }}">
                        {{ $label }}
                    </span>
                </li>
            @endforeach
        </ol>

        <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-4" aria-labelledby="repDetail">
            <h2 id="repDetail" class="text-[18px] font-bold">Yang Kamu Laporkan</h2>

            <dl class="grid grid-cols-1 sm:grid-cols-[160px_1fr] gap-x-4 gap-y-3 text-[14px]">
                <dt class="text-on-surface-muted">Konten</dt>
                <dd class="font-semibold break-words">
                    {{ $report->type_label }} #{{ $report->content_id }}

                    @if($content)
                        <span class="block font-normal text-on-surface-muted">
                            {{ \Illuminate\Support\Str::limit($content, 120) }}
                        </span>
                    @else
                        <span class="block font-normal text-on-surface-muted">
                            Konten sudah tidak tersedia.
                        </span>
                    @endif
                </dd>

                <dt class="text-on-surface-muted">Dikirim</dt>
                <dd>
                    {{ $report->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                </dd>

                <dt class="text-on-surface-muted">Penjelasan</dt>
                <dd class="whitespace-pre-line break-words">
                    {{ $report->description ?: '—' }}
                </dd>
            </dl>
        </section>

        @if($report->state !== Report::BARU)
            <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-3" aria-labelledby="repResult">
                <h2 id="repResult" class="text-[18px] font-bold">Tindak Lanjut Admin</h2>

                <p class="text-[14px] text-on-surface-muted">
                    Ditangani {{ $report->handled_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB.
                </p>

                <p class="text-[15px] whitespace-pre-line break-words">
                    {{ $report->resolution_notes ?: 'Admin sedang meninjau laporan ini.' }}
                </p>
            </section>
        @endif

        @if($editable)
            <div class="flex flex-wrap gap-2.5 justify-end">
                <button type="button" @click="del = true" class="h-11 px-5 rounded-full border border-border bg-white text-on-error-container text-[14px] font-bold inline-flex items-center gap-1.5">
                    <span class="msr" style="font-size:18px" aria-hidden="true">delete</span>
                    Tarik Laporan
                </button>

                <a href="{{ route('reports.edit', $report) }}" class="h-11 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center gap-1.5">
                    <span class="msr" style="font-size:18px" aria-hidden="true">edit</span>
                    Ubah Laporan
                </a>
            </div>
        @else
            <p class="text-[13px] text-on-surface-muted">
                Laporan yang sudah ditinjau admin tidak bisa diubah atau ditarik.
            </p>
        @endif
    </div>

    @if($editable)
        <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="del = false">
            <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delRepTitle" aria-describedby="delRepDesc"
                 class="w-full max-w-[400px] bg-white rounded-3xl p-6 flex flex-col gap-2">

                <h3 id="delRepTitle" class="text-[20px] leading-[1.3] font-bold">
                    Tarik laporan {{ $report->code }}?
                </h3>

                <p id="delRepDesc" class="text-[14px] text-on-surface-muted">
                    Laporan "{{ $report->reason }}" atas {{ $report->type_label }} #{{ $report->content_id }} akan dihapus dan tidak ditinjau admin.
                </p>

                <form method="POST" action="{{ route('reports.destroy', $report) }}" class="grid grid-cols-2 gap-2.5 mt-3.5">
                    @csrf
                    @method('DELETE')

                    <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="del = false">
                        Batal
                    </button>

                    <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menarik…">
                        Tarik Laporan
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection