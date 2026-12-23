@extends('layouts.app')

@section('title', 'Pesan | SKENA')

@section('content')
<div class="flex items-center gap-[10px] mb-6">
    <form method="GET" action="{{ route('messages.index') }}" class="h-[44px] w-[360px] max-w-full px-5 rounded-full border border-border bg-white flex items-center gap-[10px] box-border">
        @if($activeRoom)
            <input type="hidden" name="room" value="{{ $activeRoom->key }}">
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
        <h1 class="m-0 text-headline-lg">Pesan</h1>
    </div>
    <p class="mt-[10px] text-body-md text-on-surface-muted">
        Satu ruang chat untuk setiap orang. Setiap pesan tetap tercatat pada pesanannya. Hanya pesan teks.
    </p>
</div>

@if($rooms->isEmpty())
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

            @foreach($rooms as $room)
                @php
                    $isCurrent = $activeRoom && $activeRoom->key === $room->key;
                    $initials  = collect(preg_split('/\s+/', trim($room->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $lastMsg   = $room->lastMessage;
                    $lastAt    = $lastMsg?->created_at?->timezone('Asia/Jakarta');
                    $orderInfo = $room->orders->count() > 1
                        ? $room->orders->count() . ' pesanan'
                        : ($room->orders->first()->service?->judul ?? $room->orders->first()->code);
                @endphp

                <a href="{{ route('messages.index', ['room' => $room->key, 'search' => $search ?: null]) }}"
                   @if($isCurrent) aria-current="true" @endif
                   class="flex gap-3 items-center px-3.5 py-3 rounded-[18px] transition-colors {{ $isCurrent ? 'bg-tint' : 'hover:bg-surface' }}">
                    <span class="w-[42px] h-[42px] rounded-full grid place-items-center font-bold text-[14px] shrink-0 {{ $isCurrent ? 'bg-white text-primary' : 'bg-tint text-primary' }}">
                        {{ $initials ?: 'SK' }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex gap-2 items-baseline">
                            <span class="font-bold text-[14px] text-on-surface truncate flex-1">{{ $room->title }}</span>
                            <span class="text-[11px] text-on-surface-muted shrink-0">
                                {{ $lastAt ? ($lastAt->isToday() ? $lastAt->format('H.i') : $lastAt->translatedFormat('d M')) : '' }}
                            </span>
                        </div>
                        <div class="font-semibold text-[12px] text-primary truncate">{{ $orderInfo }}</div>
                        <div class="flex gap-2 items-center">
                            <span class="flex-1 text-[13px] truncate {{ $room->unread > 0 ? 'text-on-surface font-medium' : 'text-on-surface-muted' }}">
                                @if($lastMsg && (int) $lastMsg->sender_id === (int) auth()->id())Kamu: @endif{{ $lastMsg ? $lastMsg->displayText() : 'Belum ada pesan' }}
                            </span>
                            @if($room->unread > 0)
                                <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-primary text-white text-[11px] font-bold grid place-items-center shrink-0">
                                    {{ $room->unread }}<span class="sr-only"> pesan belum dibaca</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="lg:col-span-8 flex flex-col min-h-0"
             x-data="{
                baseUrl: @js(url('messages')),
                editId: @js(old('editing_message_id') ? (int) old('editing_message_id') : null),
                editText: @js(old('message', '')),
                startEdit(id, text) {
                    this.editId = id;
                    this.editText = text;
                    this.$nextTick(() => this.$refs.msgInput?.focus());
                },
                cancelEdit() {
                    this.editId = null;
                    this.editText = '';
                }
             }">
            @if($activeRoom)
                @php
                    $partner     = $activeRoom->partner;
                    $partnerMeta = collect([$partner?->major, $partner?->angkatan])->filter()->implode(' ');
                    $initials    = collect(preg_split('/\s+/', trim($activeRoom->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $WP          = \App\Models\WorkProgress::class;
                    $statusOf    = function ($order) use ($WP) {
                        $st = $order->latestWorkProgress?->status ?? $WP::STATUS_MENUNGGU;
                        return [$WP::LABELS[$st] ?? ucfirst($st), $WP::TONES[$st] ?? $WP::TONES[$WP::STATUS_MENUNGGU]];
                    };
                    $multiOrder  = $activeRoom->orders->count() > 1;
                @endphp

                <div class="flex flex-wrap items-center gap-3 px-6 py-4 border-b border-border">
                    <span class="w-11 h-11 rounded-full bg-tint text-primary grid place-items-center font-bold text-[14px] shrink-0">
                        {{ $initials ?: 'SK' }}
                    </span>
                    <div class="min-w-0">
                        <div class="font-semibold text-[16px] text-on-surface">{{ $activeRoom->title }}</div>
                        <div class="text-[12px] text-on-surface-muted">
                            {{ $activeRoom->partnerRole }}{{ $partnerMeta ? ' · ' . $partnerMeta : '' }}
                        </div>
                    </div>
                    <span class="flex-1"></span>
                    <span class="h-8 px-3.5 rounded-full border border-border inline-flex items-center gap-1.5 font-semibold text-[13px] text-on-surface">
                        <span class="msr text-primary" style="font-size:16px">receipt_long</span>
                        {{ $multiOrder ? $activeRoom->orders->count() . ' pesanan bersama' : ($activeOrder->service?->judul ?? $activeOrder->code) }}
                    </span>
                    @unless($multiOrder)
                        @php [$progLabel, $progTone] = $statusOf($activeOrder); @endphp
                        <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-[7px] {{ $progTone[0] }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                            {{ $progLabel }}
                        </span>
                    @endunless
                </div>

                <div class="flex-1 p-6 flex flex-col gap-3.5 bg-surface overflow-y-auto" id="chatThread">
                    @if($activeRoom->messages->isEmpty())
                        <div class="flex-1 flex flex-col items-center justify-center text-center gap-2.5">
                            <span class="w-14 h-14 rounded-full bg-tint text-primary grid place-items-center msr" style="font-size:26px">chat_bubble</span>
                            <span class="font-semibold text-[16px] text-on-surface">Belum ada pesan.</span>
                            <span class="text-[14px] text-on-surface-muted">Mulai percakapan dengan {{ $activeRoom->partner?->name ?? 'lawan bicaramu' }}.</span>
                        </div>
                    @else
                        @php $lastDate = null; $lastOrderId = null; @endphp
                        @foreach($activeRoom->messages as $msg)
                            @php
                                $msgAt   = $msg->created_at?->timezone('Asia/Jakarta');
                                $msgDate = $msgAt?->format('Y-m-d');
                                $isMine  = (int) $msg->sender_id === (int) auth()->id();
                                $msgOrder = $activeRoom->orders->firstWhere('id', $msg->order_id);
                            @endphp

                            @if($msgDate !== $lastDate)
                                @php
                                    $dateLabel = $msgAt?->isToday()
                                        ? 'Hari ini'
                                        : ($msgAt?->isYesterday() ? 'Kemarin' : $msgAt?->translatedFormat('d M Y'));
                                    $lastDate = $msgDate;
                                    $lastOrderId = null;
                                @endphp
                                <div class="flex items-center gap-3 font-semibold text-[12px] text-on-surface-muted my-1">
                                    <div class="h-px bg-border flex-1"></div>
                                    {{ $dateLabel }}
                                    <div class="h-px bg-border flex-1"></div>
                                </div>
                            @endif

                            @if($multiOrder && $msgOrder && $msg->order_id !== $lastOrderId)
                                <div class="flex justify-center">
                                    <span class="h-7 px-3 rounded-full bg-white border border-border inline-flex items-center gap-1.5 font-semibold text-[12px] text-on-surface-muted">
                                        <span class="msr text-primary" style="font-size:14px">receipt_long</span>
                                        {{ $msgOrder->service?->judul ?? 'Pesanan' }} · {{ $msgOrder->code }}
                                    </span>
                                </div>
                            @endif
                            @php $lastOrderId = $msg->order_id; @endphp

                            <div class="relative flex flex-col gap-1 max-w-[75%] {{ $isMine ? 'self-end items-end' : 'self-start items-start' }}"
                                 x-data="{ openMenu: false }"
                                 @click.outside="openMenu = false">
                                <div class="flex items-center gap-2 {{ $isMine ? 'flex-row-reverse' : '' }}">
                                    <div class="px-4 py-3 text-[15px] leading-relaxed
                                        {{ $msg->isDeleted()
                                            ? 'bg-surface-dim text-on-surface-muted italic rounded-[18px]'
                                            : ($isMine
                                                ? 'bg-primary text-white rounded-[18px_18px_6px_18px]'
                                                : 'bg-white text-on-surface border border-border rounded-[18px_18px_18px_6px]') }}">
                                        {{ $msg->displayText() }}
                                    </div>

                                    @if($isMine && !$msg->isDeleted())
                                        <button type="button"
                                                @click="openMenu = !openMenu"
                                                aria-label="Opsi pesan"
                                                class="w-7 h-7 rounded-full grid place-items-center text-on-surface-muted bg-white border border-border hover:text-primary cursor-pointer shrink-0">
                                            <span class="msr" style="font-size:16px">more_horiz</span>
                                        </button>
                                    @endif
                                </div>

                                <span class="text-[11px] text-on-surface-muted">
                                    {{ $msgAt?->format('H.i') }}
                                    @if($msg->isEdited()) (diubah) @endif
                                </span>

                                @if($isMine && !$msg->isDeleted())
                                    <div x-show="openMenu" x-cloak role="menu"
                                         class="absolute right-0 top-[calc(100%+4px)] w-40 bg-white border border-border rounded-[18px] shadow-card-hover p-1.5 z-20">
                                        <button type="button" role="menuitem"
                                                @click="openMenu = false; startEdit({{ $msg->id }}, @js($msg->message))"
                                                class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-[12px] font-semibold text-[14px] text-on-surface hover:bg-surface border-0 bg-transparent cursor-pointer text-left">
                                            <span class="msr text-primary" style="font-size:18px">edit</span>
                                            Ubah
                                        </button>
                                        <button type="button" role="menuitem"
                                                @click="openMenu = false; openDeleteMessageModal({{ $msg->id }})"
                                                class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-[12px] font-semibold text-[14px] text-on-error-container hover:bg-error-container border-0 bg-transparent cursor-pointer text-left">
                                            <span class="msr" style="font-size:18px">delete</span>
                                            Hapus
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>

                <form method="POST"
                      :action="editId ? baseUrl + '/' + editId : '{{ route('messages.store') }}'"
                      class="px-6 py-4 border-t border-border bg-white flex flex-col gap-2.5">
                    @csrf
                    <template x-if="editId">
                        <input type="hidden" name="_method" value="PATCH">
                    </template>
                    <input type="hidden" name="editing_message_id" :value="editId ?? ''">
                    @if($multiOrder)
                        <div x-show="!editId" class="flex flex-wrap items-center gap-2">
                            <label for="chatOrder" class="text-[13px] font-semibold text-on-surface-muted">Tentang pesanan</label>
                            <select id="chatOrder" name="order_id"
                                    class="h-9 pl-3 pr-8 rounded-full border border-border bg-white font-sans text-[13px] font-semibold text-on-surface max-w-full">
                                @foreach($activeRoom->orders as $o)
                                    @php [$oLabel] = $statusOf($o); @endphp
                                    <option value="{{ $o->id }}" @selected((int) old('order_id', $activeOrder->id) === (int) $o->id)>
                                        {{ $o->service?->judul ?? 'Pesanan' }} · {{ $o->code }} ({{ $oLabel }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="order_id" value="{{ $activeOrder->id }}">
                    @endif

                    <div x-show="editId" x-cloak class="flex items-center gap-2.5 px-3.5 py-2 rounded-[14px] bg-tint font-semibold text-[13px] text-primary-hover">
                        <span class="msr" style="font-size:16px">edit</span>
                        <span>Mengubah pesan</span>
                        <span class="flex-1"></span>
                        <button type="button" @click="cancelEdit()" class="font-semibold text-[13px] text-primary bg-transparent border-0 cursor-pointer hover:underline">
                            Batal
                        </button>
                    </div>

                    @error('message')
                        <p class="m-0 text-[13px] text-on-error-container">{{ $message }}</p>
                    @enderror

                    <div class="flex gap-2.5 items-center">
                        <label class="flex-1 h-12 px-5 rounded-full border bg-white flex items-center transition-colors"
                               :class="editId ? 'border-primary' : 'border-border focus-within:border-primary'">
                            <input
                                type="text"
                                name="message"
                                x-ref="msgInput"
                                x-model="editText"
                                placeholder="Tulis pesan…"
                                aria-label="Tulis pesan"
                                required
                                maxlength="2000"
                                class="border-0 outline-none flex-1 min-w-0 font-sans text-[15px] text-on-surface bg-transparent"
                            >
                        </label>
                        <button type="submit"
                                :aria-label="editId ? 'Simpan perubahan' : 'Kirim'"
                                class="w-12 h-12 rounded-full bg-primary text-white grid place-items-center border-0 cursor-pointer hover:bg-primary-hover shrink-0">
                            <span class="msr" style="font-size:22px" x-text="editId ? 'check' : 'send'">send</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endif

<div id="deleteMessageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 hidden" role="dialog" aria-modal="true" aria-labelledby="deleteMessageTitle">
    <div class="w-[420px] max-w-[92vw] bg-white rounded-[24px] p-7 shadow-card-hover flex flex-col gap-3">
        <span class="w-[52px] h-[52px] rounded-full bg-error-container text-on-error-container grid place-items-center msr" style="font-size:26px">delete</span>
        <h3 id="deleteMessageTitle" class="m-0 text-[20px] font-bold leading-snug mt-1">Hapus pesan ini?</h3>
        <p class="m-0 text-body-md text-on-surface-muted">
            Pesan akan dihapus untuk kedua pihak dan diganti tulisan “Pesan dihapus”.
        </p>
        <div class="grid grid-cols-2 gap-2.5 mt-3">
            <button type="button" onclick="closeDeleteMessageModal()"
                    class="h-[46px] rounded-full border border-border bg-white text-on-surface font-bold text-[14px] hover:bg-surface cursor-pointer">
                Batal
            </button>
            <form id="deleteMessageForm" method="POST" class="contents">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="h-[46px] rounded-full bg-error text-white font-bold text-[14px] hover:opacity-90 border-0 cursor-pointer">
                    Hapus
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const chatThread = document.getElementById('chatThread');
    if (chatThread) {
        chatThread.scrollTop = chatThread.scrollHeight;
    }

    const messagesBaseUrl = @js(url('messages'));

    function openDeleteMessageModal(messageId) {
        document.getElementById('deleteMessageForm').action = messagesBaseUrl + '/' + messageId;
        document.getElementById('deleteMessageModal').classList.remove('hidden');
    }

    function closeDeleteMessageModal() {
        document.getElementById('deleteMessageModal').classList.add('hidden');
    }

    document.getElementById('deleteMessageModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeDeleteMessageModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDeleteMessageModal();
    });
</script>
@endpush
