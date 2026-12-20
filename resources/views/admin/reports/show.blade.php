@extends('layouts.admin')
@section('page-title', 'Tinjau Laporan')

{{-- PBI-18 sisi admin: detail laporan, keputusan moderasi terkait (PBI-03), dan pembaruan status penanganan. --}}
@php
    use App\Models\Report;
    $modTones = [
        'tampil'        => 'bg-success-container text-on-success-container',
        'disembunyikan' => 'bg-warning-container text-on-warning-container',
        'dihapus'       => 'bg-error-container text-on-error-container',
    ];
    $contentUrl = match ($report->content_type) {
        'service' => $content ? route('services.show', $report->content_id) : null,
        default   => null,
    };
    $picked = old('status', $report->state === Report::BARU ? Report::DIPROSES : $report->state);
@endphp

@section('page-head')
    <div class="pt-8 pb-8">
        <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-primary hover:text-primary-hover">
            <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>Kembali ke Laporan Pengguna
        </a>
        <div class="mt-5 text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">LAPORAN {{ $report->code }}</div>
        <div class="mt-2.5 flex flex-wrap items-center gap-3">
            <h1 class="m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold break-words">{{ $report->reason }}</h1>
            <span class="h-8 px-3.5 rounded-full text-[13px] font-bold inline-flex items-center gap-1.5 {{ $report->status_tone }}">
                <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $report->status_label }}
            </span>
        </div>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 items-start">
    <div class="flex flex-col gap-6">
        <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-4" aria-labelledby="repTitle">
            <h2 id="repTitle" class="text-[18px] font-bold">Isi Laporan</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-x-4 gap-y-3 text-[14px]">
                <dt class="text-on-surface-muted">Konten</dt>
                <dd class="break-words">
                    <span class="font-semibold">{{ $report->type_label }} #{{ $report->content_id }}</span>
                    @if($content)
                        <span class="block text-on-surface-muted">{{ \Illuminate\Support\Str::limit($content, 160) }}</span>
                        @if($contentUrl)<a href="{{ $contentUrl }}" target="_blank" rel="noopener" class="text-primary font-semibold">Buka konten (tab baru)</a>@endif
                    @else
                        <span class="block text-on-surface-muted">Konten sudah tidak tersedia.</span>
                    @endif
                </dd>
                <dt class="text-on-surface-muted">Pelapor</dt>
                <dd>{{ $report->reporter?->name ?? 'Pengguna terhapus' }}@if($report->reporter?->email)<span class="text-on-surface-muted"> · {{ $report->reporter->email }}</span>@endif</dd>
                <dt class="text-on-surface-muted">Dikirim</dt>
                <dd>{{ $report->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</dd>
                <dt class="text-on-surface-muted">Penjelasan</dt>
                <dd class="whitespace-pre-line break-words">{{ $report->description ?: '—' }}</dd>
            </dl>
        </section>

        <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-4" aria-labelledby="modTitle">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h2 id="modTitle" class="text-[18px] font-bold">Keputusan Moderasi</h2>
                <a href="{{ route('admin.moderasi.create', ['jenis' => $report->content_type, 'konten' => $report->content_id, 'laporan' => $report->id]) }}"
                   class="h-10 px-4 rounded-full bg-tint text-primary hover:bg-primary hover:text-white text-[14px] font-semibold inline-flex items-center gap-1.5">
                    <span class="msr" style="font-size:18px" aria-hidden="true">shield_person</span>Tindak Konten
                </a>
            </div>
            @forelse($report->moderations as $m)
                <a href="{{ route('admin.moderasi.show', $m) }}" class="flex flex-wrap items-center gap-3 p-4 rounded-2xl border border-border hover:border-secondary">
                    <span class="h-7 px-3 rounded-full text-[12px] font-bold inline-flex items-center {{ $modTones[$m->status] ?? 'bg-surface' }}">{{ $m->status_label }}</span>
                    <span class="flex-1 min-w-0 text-[14px] break-words">{{ $m->reason ?: 'Tanpa alasan' }}</span>
                    <span class="text-[12px] text-on-surface-muted">{{ $m->moderator?->name }} · {{ ($m->moderated_at ?? $m->created_at)?->locale('id')->diffForHumans() }}</span>
                </a>
            @empty
                <p class="text-[14px] text-on-surface-muted">Belum ada keputusan moderasi untuk laporan ini. Gunakan <b>Tindak Konten</b> untuk menyembunyikan atau menghapus kontennya.</p>
            @endforelse
        </section>
    </div>

    <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-4" aria-labelledby="handleTitle">
        <h2 id="handleTitle" class="text-[18px] font-bold">Penanganan</h2>
        @if($report->handled_at)
            <p class="text-[13px] text-on-surface-muted">Terakhir diperbarui {{ $report->handler?->name ?? 'admin' }} · {{ $report->handled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</p>
        @endif
        <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <fieldset class="fld">
                <legend class="mb-1.5 text-[14px] font-semibold">Status</legend>
                <div class="grid grid-cols-2 gap-2" role="radiogroup">
                    @foreach([Report::DIPROSES, Report::SELESAI] as $key)
                        <label class="h-12 rounded-full border text-[14px] font-semibold grid place-items-center cursor-pointer has-[:checked]:bg-primary has-[:checked]:border-primary has-[:checked]:text-white bg-white border-border hover:border-secondary has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-tint-strong">
                            <input type="radio" name="status" value="{{ $key }}" class="sr-only" @checked($picked === $key) required>{{ Report::STATUS_LABELS[$key] }}
                        </label>
                    @endforeach
                </div>
                @error('status')<p class="err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
            </fieldset>
            <div class="fld">
                <label for="r_notes">Hasil tindak lanjut <span class="opt">(wajib saat Selesai)</span></label>
                <textarea id="r_notes" name="resolution_notes" rows="5" maxlength="1000" class="inp"
                          placeholder="Contoh: Jasa disembunyikan karena meminta transfer di luar platform."
                          aria-invalid="{{ $errors->has('resolution_notes') ? 'true' : 'false' }}" aria-describedby="r_notes_err">{{ old('resolution_notes', $report->resolution_notes) }}</textarea>
                <p class="text-[12px] text-on-surface-muted">Catatan ini ditampilkan ke pelapor.</p>
                @error('resolution_notes')<p class="err" id="r_notes_err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
            </div>
            <button type="submit" class="h-12 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">Simpan Status</button>
        </form>
    </section>
</div>
@endsection
