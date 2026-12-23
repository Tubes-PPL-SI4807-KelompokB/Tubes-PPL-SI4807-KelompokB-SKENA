{{--
    Satu pesan di room chat (PBI-15), dipakai saat halaman dirender dan saat pesan
    dikirim/diubah/dihapus tanpa memuat ulang halaman.

    Variabel: $msg, $dateLabel (null = tanpa pemisah tanggal), $orderLabel (null = tanpa label pesanan)
--}}
@php
    $msgAt  = $msg->created_at?->timezone('Asia/Jakarta');
    $isMine = (int) $msg->sender_id === (int) auth()->id();
@endphp

@if($dateLabel)
    <div class="flex items-center gap-3 font-semibold text-[12px] text-on-surface-muted my-1" data-chat-date="{{ $msgAt?->format('Y-m-d') }}">
        <div class="h-px bg-border flex-1"></div>
        {{ $dateLabel }}
        <div class="h-px bg-border flex-1"></div>
    </div>
@endif

@if($orderLabel)
    <div class="flex justify-center">
        <span class="h-7 px-3 rounded-full bg-white border border-border inline-flex items-center gap-1.5 font-semibold text-[12px] text-on-surface-muted">
            <span class="msr text-primary" style="font-size:14px">receipt_long</span>
            {{ $orderLabel }}
        </span>
    </div>
@endif

<div class="relative flex flex-col gap-1 max-w-[75%] {{ $isMine ? 'self-end items-end' : 'self-start items-start' }}"
     data-message-id="{{ $msg->id }}"
     data-order-id="{{ $msg->order_id }}"
     data-date="{{ $msgAt?->format('Y-m-d') }}"
     x-data="{ openMenu: false }"
     @click.outside="openMenu = false">
    <div class="flex items-center gap-2 {{ $isMine ? 'flex-row-reverse' : '' }}">
        <div data-text class="px-4 py-3 text-[15px] leading-relaxed whitespace-pre-line break-words
            {{ $msg->isDeleted()
                ? 'bg-surface-dim text-on-surface-muted italic rounded-[18px]'
                : ($isMine
                    ? 'bg-primary text-white rounded-[18px_18px_6px_18px]'
                    : 'bg-white text-on-surface border border-border rounded-[18px_18px_18px_6px]') }}">{{ $msg->displayText() }}</div>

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
                    @click="openMenu = false; startEdit({{ $msg->id }}, $root.querySelector('[data-text]').textContent)"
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
