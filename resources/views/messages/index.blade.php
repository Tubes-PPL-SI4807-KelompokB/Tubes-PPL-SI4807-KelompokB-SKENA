@extends('layouts.app')

@section('title', 'Manajemen Chat | SKENA')

@section('content')
<div class="flex items-center gap-[10px] mb-6">
    <form method="GET" action="{{ route('messages.index') }}" class="h-[44px] w-[360px] max-w-full px-5 rounded-full border border-border bg-white flex items-center gap-[10px] box-border">
        @if($activeOrder)
            <input type="hidden" name="order_id" value="{{ $activeOrder->id }}">
        @endif
        <span class="msr text-on-surface-muted" style="font-size:20px">search</span>
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            placeholder="Cari percakapan…"
            aria-label="Cari percakapan"
            class="border-0 outline-none bg-transparent font-sans text-[15px] text-on-surface flex-1 min-w-0"
        >
    </form>
</div>

<div class="pt-2 pb-8">
    <div class="text-label-sm text-primary tracking-widest uppercase">CHAT</div>
    <div class="flex items-center gap-[14px] mt-[10px]">
        <span class="inline-flex h-[30px] items-center px-[14px] rounded-full bg-primary text-white font-bold text-[13px]">PBI-15</span>
        <h1 class="m-0 text-headline-lg">Manajemen Chat/Komunikasi</h1>
        <span class="text-[14px] font-semibold text-on-surface-muted">Sprint 2</span>
    </div>
    <p class="mt-[10px] text-body-md text-on-surface-muted">
        Satu percakapan untuk setiap pesanan. Hanya pesan teks.
    </p>
</div>

@if($conversations->isEmpty())
    <div class="min-h-[420px] rounded-[24px] bg-white border border-border flex flex-col items-center justify-center text-center gap-[10px] p-8">
        <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center msr" style="font-size:30px">forum</span>
        <div class="font-semibold text-[18px] mt-2 text-on-surface">Belum ada percakapan</div>
        <p class="m-0 max-w-[300px] text-body-md text-on-surface-muted">
            Percakapan muncul otomatis setelah kamu membuat atau menerima pesanan.
        </p>
        <a href="{{ route('home') }}"
           class="mt-2 h-[44px] px-[22px] rounded-full bg-white text-on-surface border border-border inline-flex items-center justify-center font-bold text-[14px] hover:bg-surface">
            Cari Jasa
        </a>
    </div>
@else
    <div class="grid grid-cols-1 lg:grid-cols-12 bg-white border border-border rounded-[24px] shadow-card overflow-hidden min-h-[640px] lg:h-[680px]">
        <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-border p-4 flex flex-col gap-1 overflow-y-auto">
            <div class="flex justify-between items-center px-1.5 pt-1 pb-3">
                <span class="font-bold text-[18px] text-on-surface">Percakapan</span>
                <span class="text-[12px] text-on-surface-muted">{{ $totalUnread }} belum dibaca</span>
            </div>

            @foreach($conversations as $conv)
                @php
                    $isCurrent   = $activeOrder && $activeOrder->id === $conv->id;
                    $isSeeker    = (int) auth()->id() === (int) $conv->seeker_id;
                    $partner     = $isSeeker ? $conv->service?->provider : $conv->seeker;
                    $partnerName = $partner?->name ?? 'Pengguna SKENA';
                    $initials    = collect(preg_split('/\s+/', trim($partnerName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $lastMsg     = $conv->messages->last();
                    $unreadCount = $conv->messages->where('sender_id', '!=', auth()->id())->whereNull('read_at')->count();
                @endphp

                <a href="{{ route('messages.index', ['order_id' => $conv->id, 'search' => $search]) }}"
                   class="flex gap-3 items-center px-3.5 py-3 rounded-[18px] transition-colors {{ $isCurrent ? 'bg-tint' : 'hover:bg-surface' }}">
                    <span class="w-[42px] h-[42px] rounded-full grid place-items-center font-bold text-[14px] shrink-0 {{ $isCurrent ? 'bg-white text-primary' : 'bg-tint text-primary' }}">
                        {{ $initials ?: 'SK' }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex gap-2 items-baseline">
                            <span class="font-bold text-[14px] text-on-surface truncate flex-1">{{ $partnerName }}</span>
                            <span class="text-[11px] text-on-surface-muted shrink-0">
                                {{ $lastMsg?->created_at?->format('H.i') ?? '' }}
                            </span>
                        </div>
                        <div class="font-semibold text-[12px] text-primary truncate">
                            {{ $conv->service?->judul ?? $conv->code }}
                        </div>
                        <div class="flex gap-2 items-center">
                            <span class="flex-1 text-[13px] truncate {{ $unreadCount > 0 ? 'text-on-surface font-medium' : 'text-on-surface-muted' }}">
                                {{ $lastMsg ? $lastMsg->displayText() : 'Belum ada pesan' }}
                            </span>
                            @if($unreadCount > 0)
                                <span aria-label="Belum dibaca" class="w-[9px] h-[9px] rounded-full bg-primary shrink-0"></span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="lg:col-span-8 flex flex-col min-h-0">
            @if($activeOrder)
                @php
                    $isSeeker     = (int) auth()->id() === (int) $activeOrder->seeker_id;
                    $partner      = $isSeeker ? $activeOrder->service?->provider : $activeOrder->seeker;
                    $partnerName  = $partner?->name ?? 'Pengguna SKENA';
                    $partnerRole  = $isSeeker ? 'Penyedia Jasa' : 'Pencari Jasa';
                    $partnerMeta  = collect([$partner?->major, $partner?->angkatan])->filter()->implode(' ');
                    $initials     = collect(preg_split('/\s+/', trim($partnerName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $progStatus   = $activeOrder->latestWorkProgress?->status ?? 'menunggu';
                    $progLabel    = \App\Models\WorkProgress::LABELS[$progStatus] ?? ucfirst($progStatus);
                    $progTone     = \App\Models\WorkProgress::TONES[$progStatus] ?? \App\Models\WorkProgress::TONES['menunggu'];
                @endphp

                <div class="flex flex-wrap items-center gap-3 px-6 py-4 border-b border-border">
                    <span class="w-11 h-11 rounded-full bg-tint text-primary grid place-items-center font-bold text-[14px] shrink-0">
                        {{ $initials ?: 'SK' }}
                    </span>
                    <div>
                        <div class="font-semibold text-[16px] text-on-surface">{{ $partnerName }}</div>
                        <div class="text-[12px] text-on-surface-muted">
                            {{ $partnerRole }}{{ $partnerMeta ? ' · ' . $partnerMeta : '' }}
                        </div>
                    </div>
                    <span class="flex-1"></span>
                    <span class="h-8 px-3.5 rounded-full border border-border inline-flex items-center gap-1.5 font-semibold text-[13px] text-on-surface">
                        <span class="msr text-primary" style="font-size:16px">receipt_long</span>
                        {{ $activeOrder->service?->judul ?? $activeOrder->code }}
                    </span>
                    <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-[7px] {{ $progTone[0] }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                        {{ $progLabel }}
                    </span>
                </div>

                <div class="flex-1 p-6 flex flex-col gap-3.5 bg-surface overflow-y-auto" id="chatThread">
                    @if($activeOrder->messages->isEmpty())
                        <div class="flex-1 flex flex-col items-center justify-center text-center gap-2.5">
                            <span class="w-14 h-14 rounded-full bg-tint text-primary grid place-items-center msr" style="font-size:26px">chat_bubble</span>
                            <span class="font-semibold text-[16px] text-on-surface">Belum ada pesan.</span>
                            <span class="text-[14px] text-on-surface-muted">Mulai percakapan untuk pesanan ini.</span>
                        </div>
                    @else
                        @php $lastDate = null; @endphp
                        @foreach($activeOrder->messages as $msg)
                            @php
                                $msgDate = $msg->created_at?->format('Y-m-d');
                                $isMine  = (int) $msg->sender_id === (int) auth()->id();
                            @endphp

                            @if($msgDate !== $lastDate)
                                @php
                                    $dateLabel = $msg->created_at?->isToday()
                                        ? 'Hari ini'
                                        : ($msg->created_at?->isYesterday() ? 'Kemarin' : $msg->created_at?->translatedFormat('d M Y'));
                                    $lastDate = $msgDate;
                                @endphp
                                <div class="flex items-center gap-3 font-semibold text-[12px] text-on-surface-muted my-1">
                                    <div class="h-px bg-border flex-1"></div>
                                    {{ $dateLabel }}
                                    <div class="h-px bg-border flex-1"></div>
                                </div>
                            @endif

                            <div class="flex flex-col gap-1 max-w-[75%] {{ $isMine ? 'self-end items-end' : 'self-start items-start' }}">
                                <div class="px-4 py-3 text-[15px] leading-relaxed
                                    {{ $msg->isDeleted()
                                        ? 'bg-surface-dim text-on-surface-muted italic rounded-[18px]'
                                        : ($isMine
                                            ? 'bg-primary text-white rounded-[18px_18px_6px_18px]'
                                            : 'bg-white text-on-surface border border-border rounded-[18px_18px_18px_6px]') }}">
                                    {{ $msg->displayText() }}
                                </div>
                                <span class="text-[11px] text-on-surface-muted">
                                    {{ $msg->created_at?->format('H.i') }}
                                    @if($msg->isEdited()) (diubah) @endif
                                </span>
                            </div>
                        @endforeach
                    @endif
                </div>

                <form method="POST" action="{{ route('messages.store') }}" class="px-6 py-4 border-t border-border bg-white flex flex-col gap-2">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ $activeOrder->id }}">
                    @error('message')
                        <p class="m-0 text-[13px] text-on-error-container">{{ $message }}</p>
                    @enderror
                    <div class="flex gap-2.5 items-center">
                        <label class="flex-1 h-12 px-5 rounded-full border border-border bg-white flex items-center focus-within:border-primary">
                            <input
                                type="text"
                                name="message"
                                value="{{ old('message') }}"
                                placeholder="Tulis pesan…"
                                aria-label="Tulis pesan"
                                required
                                maxlength="2000"
                                class="border-0 outline-none flex-1 min-w-0 font-sans text-[15px] text-on-surface bg-transparent"
                            >
                        </label>
                        <button type="submit"
                                aria-label="Kirim"
                                class="w-12 h-12 rounded-full bg-primary text-white grid place-items-center border-0 cursor-pointer hover:bg-primary-hover shrink-0">
                            <span class="msr" style="font-size:22px">send</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    const chatThread = document.getElementById('chatThread');
    if (chatThread) {
        chatThread.scrollTop = chatThread.scrollHeight;
    }
</script>
@endpush
