@extends('layouts.admin')
@section('page-title', 'Detail Moderasi')

{{-- PBI-03 Moderasi Konten: detail satu keputusan, konten yang dimoderasi, laporan terkait, dan riwayat keputusan. --}}

@php
    $tones = [
        'tampil'        => 'bg-success-container text-on-success-container',
        'disembunyikan' => 'bg-warning-container text-on-warning-container',
        'dihapus'       => 'bg-error-container text-on-error-container',
    ];
    $name = "{$item->type_label} #{$item->content_id}";
@endphp

@section('page-head')
    <div class="pt-8 pb-8">
        <a href="{{ route('admin.moderasi.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-primary hover:text-primary-hover">
            <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>Kembali ke Moderasi Konten
        </a>
        <div class="mt-5 text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">MODERASI KONTEN</div>
        <div class="mt-2.5 flex flex-wrap items-center gap-3">
            <h1 class="m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">{{ $name }}</h1>
            <span class="h-8 px-3.5 rounded-full text-[13px] font-bold inline-flex items-center gap-1.5 {{ $tones[$item->status] ?? 'bg-surface' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $item->status_label }}
            </span>
            @unless($latest)
                <span class="h-8 px-3.5 rounded-full bg-surface border border-border text-[13px] font-semibold inline-flex items-center">Sudah ada keputusan lebih baru</span>
            @endunless
        </div>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 items-start">
    <div class="flex flex-col gap-6">
        <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8" aria-labelledby="decTitle">
            <div class="flex flex-wrap justify-between items-start gap-3">
                <h2 id="decTitle" class="text-[18px] font-bold">Keputusan</h2>
                @if($latest)
                    <a href="{{ route('admin.moderasi.edit', $item) }}" class="h-10 px-4 rounded-full border border-border bg-white text-[14px] font-semibold inline-flex items-center gap-1.5 hover:border-secondary">
                    <span class="msr" style="font-size:18px" aria-hidden="true">edit</span>Ubah Keputusan
                </a>
                @endif
            </div>
            <dl class="mt-4 divide-y divide-border text-[14px]">
                @foreach([
                    ['Alasan', $item->reason ?: '—'],
                    ['Moderator', $item->moderator?->name ?? '—'],
                    ['Waktu', ($item->moderated_at ?? $item->created_at)?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H.i') . ' WIB'],
                    ['Kode aksi', $item->action],
                ] as [$label, $value])
                    <div class="py-3.5 grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4">
                        <dt class="font-semibold text-on-surface-muted">{{ $label }}</dt>
                        <dd class="break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8" aria-labelledby="contentTitle">
            <h2 id="contentTitle" class="text-[18px] font-bold">Konten yang Dimoderasi</h2>
            @if($content)
                <div class="mt-4 p-5 rounded-[20px] bg-surface border border-border">
                    <span class="inline-flex h-6 px-2.5 rounded-full bg-tint text-primary text-[12px] font-semibold items-center">{{ $name }}</span>
                    <p class="mt-2 text-[15px] leading-[1.5] font-semibold break-words">{{ $summary }}</p>
                    @if($item->content_type === 'service' && $content->deskripsi)
                        <p class="mt-1.5 text-[14px] leading-[1.5] text-on-surface-variant break-words">{{ \Illuminate\Support\Str::limit($content->deskripsi, 240) }}</p>
                    @elseif($item->content_type === 'portfolio' && $content->description)
                        <p class="mt-1.5 text-[14px] leading-[1.5] text-on-surface-variant break-words">{{ \Illuminate\Support\Str::limit($content->description, 240) }}</p>
                    @endif
                </div>
            @else
                <p class="mt-3 text-[14px] leading-normal text-on-surface-muted">Konten ini sudah tidak tersedia (mungkin sudah dihapus pemiliknya).</p>
            @endif
        </section>
    </div>

    <div class="flex flex-col gap-6">
        <aside class="bg-white border border-border rounded-3xl shadow-card p-6" aria-labelledby="reportTitle">
            <h2 id="reportTitle" class="text-[16px] font-bold">Laporan Terkait</h2>
            @if($item->report)
                <dl class="mt-3 text-[14px] flex flex-col gap-2">
                    <div><dt class="inline font-semibold">Laporan #{{ $item->report->id }}:</dt> <dd class="inline">{{ $item->report->reason }}</dd></div>
                    @if($item->report->description)<dd class="text-on-surface-variant break-words">{{ \Illuminate\Support\Str::limit($item->report->description, 200) }}</dd>@endif
                    <dd class="text-[12px] text-on-surface-muted">Status laporan: {{ $item->report->status }}</dd>
                </dl>
            @else
                <p class="mt-3 text-[14px] leading-normal text-on-surface-muted">Keputusan ini tidak terkait laporan pengguna.</p>
            @endif
        </aside>

        <aside class="bg-white border border-border rounded-3xl shadow-card p-6" aria-labelledby="histTitle">
            <h2 id="histTitle" class="text-[16px] font-bold">Riwayat Keputusan Lain</h2>
            @if($history->isEmpty())
                <p class="mt-3 text-[14px] leading-normal text-on-surface-muted">Belum ada keputusan lain untuk konten ini.</p>
            @else
                <ul class="mt-3 divide-y divide-border">
                    @foreach($history as $h)
                        <li>
                            <a href="{{ route('admin.moderasi.show', $h) }}" class="flex items-center justify-between gap-3 py-3 rounded-xl hover:bg-surface -mx-2 px-2">
                                <span class="min-w-0">
                                    <span class="block text-[14px] font-semibold">{{ $h->status_label }}</span>
                                    <span class="block text-[12px] text-on-surface-muted">{{ $h->moderator?->name ?? '—' }} · {{ $h->created_at?->locale('id')->diffForHumans() }}</span>
                                </span>
                                <span class="msr text-on-surface-muted" aria-hidden="true">chevron_right</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>
    </div>
</div>
@endsection
