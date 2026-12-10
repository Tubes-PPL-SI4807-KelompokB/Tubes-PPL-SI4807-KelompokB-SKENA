@extends('layouts.admin')
@section('page-title', 'Dashboard Admin')

{{-- TIM-D Dashboard Admin (FR-03) — persis Claude Design (td-1, td-2 kosong). --}}

@section('page-head')
    <form method="GET" action="{{ route('admin.users.index') }}" role="search"
          class="h-11 w-full sm:w-[340px] px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">
        <span class="msr text-on-surface-muted">search</span>
        <label for="adminSearch" class="sr-only">Cari pengguna, jasa, atau pesanan</label>
        <input id="adminSearch" type="search" name="search" placeholder="Cari pengguna, jasa, atau pesanan…"
               class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px] text-on-surface placeholder:text-on-surface-muted">
    </form>
    @include('admin._head', ['kicker' => 'RINGKASAN PLATFORM', 'title' => 'Dashboard Admin', 'desc' => 'Pantau pengguna, jasa, pesanan, dan laporan dalam satu tempat.'])
@endsection

@section('content')
    @php
        // Warna ikon & aksi per jenis aktivitas (DESIGN.md: tint biru, hijau sukses, kuning peringatan, abu netral).
        $tones = [
            'blue'  => ['ico' => 'bg-tint text-primary',                                'btn' => 'bg-surface text-on-surface hover:bg-tint'],
            'green' => ['ico' => 'bg-success-container text-on-success-container',      'btn' => 'bg-surface text-on-surface hover:bg-tint'],
            'amber' => ['ico' => 'bg-warning-container text-on-warning-container',      'btn' => 'bg-warning-container text-on-warning-container hover:brightness-95'],
            'gray'  => ['ico' => 'bg-surface text-on-surface-variant border border-border', 'btn' => 'bg-surface text-on-surface hover:bg-tint'],
        ];
    @endphp

    {{-- Kartu metrik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
        @foreach($stats as $s)
            @php $alert = $s['alert'] ?? false; @endphp
            <div class="rounded-3xl p-4 sm:p-5 flex flex-col min-w-0 shadow-card border {{ $alert ? 'bg-[#FFFBF2] border-warning/40' : 'bg-white border-border' }}">
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[11px] leading-[1.3] font-bold tracking-[0.04em] uppercase whitespace-nowrap {{ $alert ? 'text-on-warning-container' : 'text-on-surface-muted' }}">{{ $s['label'] }}</span>
                    <span class="w-9 h-9 flex-none rounded-full grid place-items-center {{ $alert ? 'bg-warning-container text-on-warning-container' : 'bg-tint text-primary' }}" aria-hidden="true">
                        <span class="msr" style="font-size:20px">{{ $s['icon'] }}</span>
                    </span>
                </div>
                <div class="mt-4 font-bold tracking-[-0.02em] leading-[1.1] {{ ($s['money'] ?? false) ? 'text-[24px] py-1.5' : 'text-[38px]' }} break-words">{{ $s['value'] }}</div>
                <div class="mt-4 pt-3.5 border-t border-border text-[13px] leading-[1.4] flex items-center gap-1.5
                    {{ $alert ? 'text-on-warning-container font-semibold' : (($s['trend'] ?? false) ? 'text-on-success-container font-semibold' : 'text-on-surface-muted') }}">
                    @if($alert)
                        <span class="w-2 h-2 rounded-full bg-warning flex-none" aria-hidden="true"></span>
                    @elseif($s['trend'] ?? false)
                        <span class="msr flex-none" style="font-size:16px" aria-hidden="true">trending_up</span>
                    @endif
                    <span class="truncate">{{ $s['note'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Log audit sistem --}}
    <section class="mt-10 bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8" aria-labelledby="auditTitle">
        <div class="flex flex-wrap justify-between items-end gap-3 pb-5 border-b border-border">
            <div>
                <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">LOG AUDIT SISTEM</div>
                <h2 id="auditTitle" class="mt-1.5 text-[18px] leading-[1.3] font-bold">Aktivitas Terbaru</h2>
            </div>
            <span class="text-[12px] text-on-surface-muted flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-success" aria-hidden="true"></span>
                Diperbarui pukul {{ now('Asia/Jakarta')->format('H.i') }} WIB
            </span>
        </div>

        @if($activities->isEmpty())
            <div class="py-14 flex flex-col items-center text-center gap-2.5">
                <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px">inbox</span></span>
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada aktivitas</div>
                <p class="max-w-[380px] text-[15px] leading-normal text-on-surface-muted">Pendaftaran mahasiswa, jasa baru, pesanan selesai, laporan, dan aksi admin akan muncul di sini.</p>
            </div>
        @else
            <ul>
                @foreach($activities as $a)
                    @php $t = $tones[$a['tone']]; @endphp
                    <li class="flex flex-wrap sm:flex-nowrap items-center gap-x-4 gap-y-3 py-5 border-b border-border">
                        <span class="w-10 h-10 flex-none rounded-full grid place-items-center {{ $t['ico'] }}" aria-hidden="true">
                            <span class="msr" style="font-size:19px">{{ $a['icon'] }}</span>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[14px] leading-[1.35]">
                                <b class="font-bold">{{ $a['title'] }}</b>
                                <span class="text-[12px] text-on-surface-muted">• {{ $a['time'] }}</span>
                                @if($a['badge'])
                                    <span class="ml-1 h-[22px] px-2.5 rounded-full bg-warning-container text-on-warning-container text-[11px] font-bold inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning" aria-hidden="true"></span>{{ $a['badge'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-[13px] leading-[1.5] text-on-surface-variant break-words">{{ $a['desc'] }}</p>
                        </div>
                        <a href="{{ $a['url'] }}" class="ml-14 sm:ml-0 h-10 px-5 rounded-full text-[13px] font-semibold inline-flex items-center flex-none transition {{ $t['btn'] }}">{{ $a['action'] }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="pt-5 flex flex-wrap justify-between items-center gap-3">
                <span class="text-[12px] text-on-surface-muted">Menampilkan {{ $activities->count() }} dari {{ number_format($activityTotal, 0, ',', '.') }} entri aktivitas terkini</span>
                <a href="{{ route('admin.logs.index') }}" class="text-[13px] font-bold text-primary hover:text-primary-hover inline-flex items-center gap-1">
                    Lihat Semua Catatan Audit <span class="msr" style="font-size:18px" aria-hidden="true">arrow_forward</span>
                </a>
            </div>
        @endif
    </section>
@endsection
