@extends('layouts.admin')
@section('page-title', 'Detail Log Admin')

{{-- PBI-03 Manajemen Log Admin (FR-09): detail satu aksi admin, hanya-baca. --}}

@section('page-head')
    <div class="pt-8 pb-8">
        <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/admin/logs') ? url()->previous() : route('admin.logs.index') }}"
           class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-primary hover:text-primary-hover">
            <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>Kembali ke Log Admin
        </a>
        <div class="mt-5 text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">{{ mb_strtoupper($log->module_label) }}</div>
        <h1 class="mt-2.5 m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">{{ $log->title }}</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">
            {{ $log->local_time?->translatedFormat('l, d F Y · H.i') }} WIB · {{ $log->created_at?->locale('id')->diffForHumans() }}
        </p>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 items-start">
    <section class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8" aria-labelledby="logDetailTitle">
        <h2 id="logDetailTitle" class="text-[18px] font-bold">Rincian Aksi</h2>
        <dl class="mt-5 divide-y divide-border text-[14px]">
            @foreach([
                ['Deskripsi', $log->description ?: '—'],
                ['Kode aksi', $log->action],
                ['Admin', ($log->admin?->name ?? 'Admin terhapus') . ($log->admin?->email ? ' · ' . $log->admin->email : '')],
                ['Target', $log->target_label ?? 'Tidak ada target'],
                ['Alamat IP', $log->ip_address ?: '—'],
            ] as [$label, $value])
                <div class="py-3.5 grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4">
                    <dt class="font-semibold text-on-surface-muted">{{ $label }}</dt>
                    <dd class="text-on-surface break-words {{ $label === 'Kode aksi' ? 'font-mono text-[13px]' : '' }}">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="py-3.5 grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4">
                <dt class="font-semibold text-on-surface-muted">Peramban</dt>
                <dd class="text-[13px] leading-[1.5] text-on-surface-variant break-all">{{ $log->user_agent ?: '—' }}</dd>
            </div>
        </dl>
        @if($targetUrl)
            <a href="{{ $targetUrl }}" class="mt-6 h-11 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-semibold inline-flex items-center gap-1.5">
                Buka {{ $log->target_label }} <span class="msr" style="font-size:18px" aria-hidden="true">arrow_forward</span>
            </a>
        @elseif($log->target_type)
            <p class="mt-6 text-[13px] text-on-surface-muted">Data target sudah tidak tersedia (kemungkinan sudah dihapus).</p>
        @endif
    </section>

    <aside class="bg-white border border-border rounded-3xl shadow-card p-6" aria-labelledby="relatedTitle">
        <h2 id="relatedTitle" class="text-[16px] font-bold">Riwayat pada Target yang Sama</h2>
        @if($related->isEmpty())
            <p class="mt-3 text-[14px] leading-normal text-on-surface-muted">Belum ada aksi lain pada target ini.</p>
        @else
            <ul class="mt-3 divide-y divide-border">
                @foreach($related as $r)
                    <li>
                        <a href="{{ route('admin.logs.show', $r) }}" class="flex items-start gap-3 py-3 rounded-xl hover:bg-surface -mx-2 px-2">
                            <span class="w-8 h-8 flex-none rounded-full bg-tint text-primary grid place-items-center" aria-hidden="true"><span class="msr" style="font-size:16px">{{ $r->icon }}</span></span>
                            <span class="min-w-0">
                                <span class="block text-[14px] font-semibold">{{ $r->title }}</span>
                                <span class="block text-[12px] text-on-surface-muted">{{ $r->admin?->name ?? 'Admin terhapus' }} · {{ $r->local_time?->translatedFormat('d M Y, H.i') }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </aside>
</div>
@endsection
