@extends('layouts.app')

@section('title', 'Manajemen Status Pengerjaan | SKENA')

@section('content')
@php
    $steps = ['Menunggu', 'Dikerjakan', 'Revisi', 'Selesai'];
    $filters = [
        'semua'      => 'Semua',
        'menunggu'   => 'Menunggu',
        'dikerjakan' => 'Dikerjakan',
        'revisi'     => 'Revisi',
        'selesai'    => 'Selesai',
    ];
@endphp

<div class="flex flex-wrap items-center gap-[10px] mb-6">
    @if(!auth()->user()?->isAdmin())
        <div role="group" class="inline-flex gap-0.5 p-[3px] rounded-full bg-white border border-border h-[44px] items-center">
            <a href="{{ route('work-progress.index', ['role' => 'penyedia', 'status' => $status, 'search' => $search]) }}"
               class="h-9 px-[18px] rounded-full font-semibold text-[14px] flex items-center whitespace-nowrap transition-colors
                   {{ $role === 'penyedia' ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-primary' }}">
                Sebagai Penyedia
            </a>
            <a href="{{ route('work-progress.index', ['role' => 'pencari', 'status' => $status, 'search' => $search]) }}"
               class="h-9 px-[18px] rounded-full font-semibold text-[14px] flex items-center whitespace-nowrap transition-colors
                   {{ $role === 'pencari' ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-primary' }}">
                Sebagai Pencari
            </a>
        </div>
    @endif

    <form method="GET" action="{{ route('work-progress.index') }}" class="h-[44px] w-[260px] px-5 rounded-full border border-border bg-white flex items-center gap-[10px] box-border">
        <input type="hidden" name="role" value="{{ $role }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <span class="msr text-on-surface-muted" style="font-size:20px">search</span>
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            placeholder="Cari pesanan…"
            aria-label="Cari pesanan"
            class="border-0 outline-none bg-transparent font-sans text-[15px] text-on-surface flex-1 min-w-0"
        >
    </form>

    <div class="flex flex-wrap gap-2 ml-auto">
        @foreach($filters as $val => $label)
            <a href="{{ route('work-progress.index', ['role' => $role, 'status' => $val, 'search' => $search]) }}"
               class="h-[44px] px-5 rounded-full font-semibold text-[14px] border whitespace-nowrap flex items-center transition-colors
                   {{ $status === $val
                       ? 'bg-primary text-white border-primary'
                       : 'bg-white text-on-surface-muted border-border hover:border-primary hover:text-primary' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>

<div class="pt-2 pb-8">
    <div class="text-label-sm text-primary tracking-widest uppercase">STATUS PENGERJAAN</div>
    <div class="flex items-center gap-[14px] mt-[10px]">
        <span class="inline-flex h-[30px] items-center px-[14px] rounded-full bg-primary text-white font-bold text-[13px]">PBI-14</span>
        <h1 class="m-0 text-headline-lg">Manajemen Status Pengerjaan</h1>
        <span class="text-[14px] font-semibold text-on-surface-muted">Sprint 2</span>
    </div>
    <p class="mt-[10px] text-body-md text-on-surface-muted">
        @if($role === 'pencari')
            Pesanan yang sudah Lunas dan sedang dikerjakan penyedia. {{ $orders->count() }} pesanan.
        @else
            Pesanan yang sudah Lunas dan sedang kamu kerjakan. {{ $orders->count() }} pesanan aktif.
        @endif
    </p>
</div>

@if($orders->isEmpty())
    <div class="bg-white border border-border rounded-[24px] flex flex-col items-center justify-center text-center gap-[10px] py-16 px-8">
        <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center msr" style="font-size:30px">engineering</span>
        <div class="text-title font-semibold mt-2">Belum ada pengerjaan aktif</div>
        <p class="m-0 max-w-[340px] text-body-md text-on-surface-muted">
            Pesanan akan muncul di sini setelah pembayaran dikonfirmasi Lunas.
        </p>
        <a href="{{ route('orders.index') }}"
           class="h-[44px] px-[22px] rounded-full bg-primary text-white flex items-center font-semibold text-[14px] mt-[10px] hover:bg-primary-hover">
            Lihat Pesanan
        </a>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-[18px]">
        @foreach($orders as $order)
            @php
                $latest        = $order->latestWorkProgress;
                $currentStatus = $latest?->status ?? \App\Models\WorkProgress::STATUS_MENUNGGU;
                $statusLabel   = \App\Models\WorkProgress::LABELS[$currentStatus] ?? ucfirst($currentStatus);
                $tone          = \App\Models\WorkProgress::TONES[$currentStatus] ?? \App\Models\WorkProgress::TONES['menunggu'];
                $stepNumber    = match($currentStatus) {
                    'menunggu'   => 1,
                    'dikerjakan' => 2,
                    'revisi'     => 3,
                    'selesai'    => 4,
                    default      => 1,
                };
                $counterpart   = $role === 'pencari'
                    ? ($order->service?->provider?->name ?? 'Penyedia Jasa')
                    : ($order->seeker?->name ?? 'Pencari Jasa');
                $counterRole   = $role === 'pencari' ? 'Penyedia' : 'Pencari';
                $initials      = collect(preg_split('/\s+/', trim($counterpart)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                $deadline      = $order->serviceRequest?->tanggal?->translatedFormat('d M Y');
            @endphp

            <div class="bg-white border border-border rounded-[24px] p-6 shadow-card hover:-translate-y-0.5 hover:shadow-card-hover transition-all flex flex-col gap-[14px]">
                <div class="flex items-center gap-[10px]">
                    <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-[7px] whitespace-nowrap {{ $tone[0] }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                        {{ $statusLabel }}
                    </span>
                    <span class="flex-1"></span>
                    <span class="text-[13px] text-on-surface-muted">{{ $order->code }}</span>
                </div>

                <div class="font-semibold text-[17px] leading-snug text-on-surface">
                    {{ $order->service?->judul ?? 'Pesanan Jasa' }}
                </div>

                <div class="flex items-center gap-2">
                    <span class="w-[30px] h-[30px] rounded-full bg-tint text-primary grid place-items-center font-bold text-[11px] shrink-0">
                        {{ $initials ?: 'SK' }}
                    </span>
                    <span class="text-[13px] text-on-surface-muted truncate">
                        {{ $counterpart }} · {{ $counterRole }}
                    </span>
                </div>

                <div class="flex items-center gap-1.5 text-[13px] text-on-surface-muted">
                    <span class="msr" style="font-size:18px">event</span>
                    <span>{{ $deadline ? 'Tenggat ' . $deadline : 'Tanpa tenggat khusus' }}</span>
                </div>

                <div class="flex flex-col gap-2">
                    <div role="img" aria-label="Langkah {{ $stepNumber }} dari 4: {{ $statusLabel }}" class="flex gap-1">
                        @for($s = 1; $s <= 4; $s++)
                            <span class="flex-1 h-1.5 rounded-full {{ $s <= $stepNumber ? 'bg-primary' : 'bg-border' }}"></span>
                        @endfor
                    </div>
                    <div class="flex justify-between text-[11px] text-on-surface-muted">
                        @foreach($steps as $stepName)
                            <span>{{ $stepName }}</span>
                        @endforeach
                    </div>
                </div>

                <a href="{{ route('work-progress.show', $order->id) }}"
                   class="h-10 px-[18px] rounded-full bg-tint text-primary border border-tint inline-flex items-center justify-center font-semibold text-[14px] hover:bg-primary hover:text-white transition-colors self-start">
                    {{ ($role === 'penyedia' || auth()->user()?->isAdmin()) ? 'Perbarui Status' : 'Pantau Status' }}
                </a>
            </div>
        @endforeach
    </div>
@endif
@endsection
