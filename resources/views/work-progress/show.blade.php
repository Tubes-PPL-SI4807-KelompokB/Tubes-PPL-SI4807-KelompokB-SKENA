@extends('layouts.app')

@section('title', ($canUpdate ? 'Perbarui Status Pengerjaan' : 'Pantau Status Pengerjaan') . ' | SKENA')

@section('content')
@php
    $steps = [
        \App\Models\WorkProgress::STATUS_MENUNGGU   => 'Menunggu',
        \App\Models\WorkProgress::STATUS_DIKERJAKAN => 'Dikerjakan',
        \App\Models\WorkProgress::STATUS_REVISI     => 'Revisi',
        \App\Models\WorkProgress::STATUS_SELESAI    => 'Selesai',
    ];
    $stepKeys    = array_keys($steps);
    $activeIndex = array_search($currentStatus, $stepKeys, true);
    $activeIndex = $activeIndex === false ? 0 : $activeIndex;

    $categoryName = $order->service?->category?->nama_kategori ?? 'Jasa';
    $serviceTitle = $order->service?->judul ?? 'Pesanan Jasa';
    $counterpart  = $canUpdate
        ? ($order->seeker?->name ?? 'Pencari Jasa')
        : ($order->service?->provider?->name ?? 'Penyedia Jasa');
    $deadline     = $order->serviceRequest?->tanggal?->translatedFormat('d M Y');
    $isPaid       = $order->payment && $order->payment->status === \App\Models\Payment::STATUS_LUNAS;
@endphp

<div class="pt-2 pb-8">
    <a href="{{ route('work-progress.index', ['role' => $canUpdate ? 'penyedia' : 'pencari']) }}"
       class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-on-surface-muted hover:text-primary mb-4">
        <span class="msr" style="font-size:18px">arrow_back</span>
        Daftar Pengerjaan
    </a>

    <div class="text-label-sm text-primary tracking-widest uppercase">
        {{ $canUpdate ? 'PERBARUI STATUS' : 'PANTAU STATUS' }}
    </div>
    <div class="flex flex-wrap items-center gap-[14px] mt-[10px]">
        <span class="inline-flex h-[30px] items-center px-[14px] rounded-full bg-primary text-white font-bold text-[13px]">PBI-14</span>
        <h1 class="m-0 text-headline-lg">Manajemen Status Pengerjaan</h1>
        <span class="text-[14px] font-semibold text-on-surface-muted">Sprint 2</span>
    </div>
    <p class="mt-[10px] text-body-md text-on-surface-muted">
        {{ $canUpdate
            ? 'Perbarui progres agar pencari jasa tahu perkembangannya.'
            : 'Tampilan hanya baca untuk pencari jasa.' }}
    </p>
</div>

@if(!$canUpdate && $currentStatus === \App\Models\WorkProgress::STATUS_SELESAI)
    <div class="flex flex-wrap items-center gap-4 px-6 py-5 rounded-[24px] bg-success-container mb-[18px]">
        <span class="w-11 h-11 rounded-full bg-white text-on-success-container grid place-items-center shrink-0">
            <span class="msr" style="font-size:24px">task_alt</span>
        </span>
        <div class="flex-1 min-w-[200px]">
            <div class="font-bold text-[17px] text-[#065F46]">Pesanan selesai. Bagaimana hasilnya?</div>
            <div class="text-[14px] text-on-success-container">Ulasanmu membantu mahasiswa lain memilih jasa.</div>
        </div>
        <a href="{{ route('reviews.index', ['order_id' => $order->id]) }}"
           class="h-11 px-[22px] rounded-full bg-primary text-white inline-flex items-center justify-center gap-1.5 font-bold text-[14px] hover:bg-primary-hover shrink-0">
            <span class="msr" style="font-size:20px">rate_review</span>
            Beri Ulasan
        </a>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-[18px] items-start">
    <div class="bg-white border border-border rounded-[24px] shadow-card p-7 flex flex-col gap-[18px]">
        <div class="flex flex-col gap-[14px]">
            <div class="text-label-sm text-primary tracking-widest uppercase">
                PESANAN {{ $order->code }}
            </div>

            <div class="flex items-center gap-4">
                <div class="w-[100px] h-[78px] rounded-[14px] bg-surface-container flex items-center justify-center shrink-0 px-2 text-center">
                    <span class="font-mono text-[11px] text-on-surface-muted line-clamp-2">{{ \Illuminate\Support\Str::limit($serviceTitle, 18) }}</span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-1.5">
                    <span class="self-start h-6 px-2.5 rounded-full bg-tint text-primary-hover text-[12px] font-semibold inline-flex items-center">
                        {{ $categoryName }}
                    </span>
                    <div class="font-semibold text-[18px] leading-snug text-on-surface truncate">{{ $serviceTitle }}</div>
                    <span class="text-[13px] text-on-surface-muted">
                        {{ $counterpart }}{{ $deadline ? ' · Tenggat ' . $deadline : '' }}
                    </span>
                </div>
                <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-[7px] shrink-0
                    {{ $isPaid ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                    {{ $isPaid ? 'Lunas' : ($order->payment?->statusLabel() ?? 'Belum Bayar') }}
                </span>
            </div>
        </div>

        <div class="h-px bg-border"></div>

        <div role="list" aria-label="Status pengerjaan" class="flex">
            @foreach($steps as $key => $label)
                @php
                    $idx    = $loop->index;
                    $isDone = $idx < $activeIndex || ($currentStatus === \App\Models\WorkProgress::STATUS_SELESAI && $idx === $activeIndex);
                    $isCurr = !$isDone && $idx === $activeIndex;
                @endphp
                <div role="listitem" class="relative flex-1 flex flex-col items-center gap-2">
                    @if(!$loop->last)
                        <span class="hidden sm:block absolute top-[13px] left-[calc(50%+18px)] right-[calc(-50%+18px)] h-[2px] {{ $idx < $activeIndex ? 'bg-primary' : 'bg-border' }}"></span>
                    @endif

                    @if($isDone)
                        <span class="w-7 h-7 rounded-full bg-primary text-white grid place-items-center z-10">
                            <span class="msr" style="font-size:18px">check</span>
                        </span>
                    @elseif($isCurr)
                        <span class="w-7 h-7 rounded-full bg-tint-strong border-2 border-primary text-primary-hover grid place-items-center font-bold text-[12px] z-10">
                            {{ $idx + 1 }}
                        </span>
                    @else
                        <span class="w-7 h-7 rounded-full bg-border text-on-surface-variant grid place-items-center font-bold text-[12px] z-10">
                            {{ $idx + 1 }}
                        </span>
                    @endif

                    <span class="text-[13px] font-semibold {{ ($isDone || $isCurr) ? ($isCurr ? 'text-primary-hover' : 'text-on-surface') : 'text-on-surface-muted' }}">
                        {{ $label }}
                    </span>
                </div>
            @endforeach
        </div>

        @if($canUpdate)
            <div class="h-px bg-border"></div>

            <div class="text-label-sm text-primary tracking-widest uppercase">PERBARUI STATUS</div>

            <form method="POST" action="{{ route('work-progress.update', $order->id) }}" class="flex flex-col gap-4">
                @csrf
                @method('PATCH')

                <label class="flex flex-col gap-2">
                    <span class="font-semibold text-[14px] text-on-surface">Status</span>
                    <select name="status"
                            class="h-12 px-5 rounded-full border border-border bg-white text-[15px] text-on-surface outline-none focus:border-primary w-full">
                        @foreach($steps as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $currentStatus) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <span class="text-[13px] text-on-error-container">{{ $message }}</span>
                    @enderror
                </label>

                <label class="flex flex-col gap-2">
                    <span class="font-semibold text-[14px] text-on-surface">Catatan</span>
                    <textarea
                        name="description"
                        rows="3"
                        maxlength="1000"
                        placeholder="Tuliskan perkembangan pengerjaan untuk pencari jasa…"
                        class="px-5 py-3.5 rounded-[20px] border border-border bg-white text-[15px] text-on-surface outline-none focus:border-primary resize-none w-full"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <span class="text-[13px] text-on-error-container">{{ $message }}</span>
                    @enderror
                </label>

                <button type="submit"
                        @disabled(!$isPaid)
                        class="h-11 px-[22px] rounded-full font-bold text-[14px] inline-flex items-center justify-center gap-1.5 self-end transition-colors
                            {{ $isPaid ? 'bg-primary text-white hover:bg-primary-hover cursor-pointer' : 'bg-border text-on-surface-muted cursor-not-allowed' }}">
                    <span class="msr" style="font-size:20px">update</span>
                    Perbarui Status
                </button>
            </form>

            <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-tint text-on-surface-variant text-[13px]">
                <span class="msr text-primary shrink-0" style="font-size:20px">info</span>
                <span>Pengerjaan dimulai setelah pembayaran Lunas.</span>
            </div>
        @else
            <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-tint text-on-surface-variant text-[13px]">
                <span class="msr text-primary shrink-0" style="font-size:20px">visibility</span>
                <span>
                    Kamu memantau progres dari penyedia.
                    <a href="{{ route('messages.index', ['order_id' => $order->id]) }}" class="font-semibold text-primary hover:underline">
                        Hubungi penyedia lewat Chat
                    </a>
                    bila ada pertanyaan.
                </span>
            </div>
        @endif
    </div>

    <div class="bg-white border border-border rounded-[24px] shadow-card p-7 flex flex-col gap-4">
        <div class="flex items-center gap-2.5">
            <div class="text-label-sm text-primary tracking-widest uppercase">RIWAYAT STATUS</div>
            <span class="flex-1"></span>
            <span class="text-[13px] text-on-surface-muted">{{ $order->workProgresses->count() }} pembaruan</span>
        </div>

        @if($order->workProgresses->isEmpty())
            <div class="py-10 text-center flex flex-col items-center gap-2 text-on-surface-muted">
                <span class="w-12 h-12 rounded-full bg-tint text-primary grid place-items-center msr" style="font-size:24px">history</span>
                <div class="font-semibold text-[15px] text-on-surface">Belum ada pembaruan status</div>
                <p class="m-0 text-[13px] max-w-[260px]">
                    Pesanan masuk antrean setelah pembayaran Lunas.
                </p>
            </div>
        @else
            <div class="flex flex-col">
                @foreach($order->workProgresses as $item)
                    @php
                        $itemTone = $item->statusTone();
                    @endphp
                    <div class="relative flex gap-4 {{ !$loop->last ? 'pb-3.5' : '' }}" x-data="{ editing: false }">
                        <span class="relative w-3 shrink-0">
                            <span class="absolute top-2 left-0 w-3 h-3 rounded-full {{ $loop->first ? 'bg-primary' : 'bg-tint-strong' }}"></span>
                            @if(!$loop->last)
                                <span class="absolute left-[5px] top-[22px] bottom-[-14px] w-[2px] bg-border"></span>
                            @endif
                        </span>

                        <div class="flex-1 flex flex-col gap-2 px-4 py-3.5 rounded-[18px] border border-border bg-white">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-[7px] {{ $itemTone[0] }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    {{ $item->statusLabel() }}
                                </span>
                                <span class="flex-1"></span>
                                <span class="text-[12px] text-on-surface-muted">
                                    {{ $item->created_at?->translatedFormat('d M Y, H.i') }} WIB
                                </span>

                                @if($canUpdate)
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editing = !editing"
                                                aria-label="Ubah catatan"
                                                title="Ubah catatan"
                                                class="w-9 h-9 rounded-full border border-border bg-white grid place-items-center text-on-surface hover:bg-tint cursor-pointer">
                                            <span class="msr" style="font-size:18px">edit</span>
                                        </button>
                                        <button type="button"
                                                onclick="openDeleteProgressModal({{ $item->id }}, '{{ addslashes($item->statusLabel()) }}')"
                                                aria-label="Hapus catatan"
                                                title="Hapus catatan"
                                                class="w-9 h-9 rounded-full border border-border bg-white grid place-items-center text-on-error-container hover:bg-error-container cursor-pointer">
                                            <span class="msr" style="font-size:18px">delete</span>
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <p x-show="!editing" class="m-0 text-[14px] text-on-surface leading-relaxed">
                                {{ $item->description ?: 'Status diperbarui menjadi ' . $item->statusLabel() . '.' }}
                            </p>

                            @if($canUpdate)
                                <form x-show="editing" x-cloak method="POST" action="{{ route('work-progress.notes.update', $item->id) }}" class="flex flex-col gap-2 mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="description" rows="2" maxlength="1000"
                                              class="px-3.5 py-2.5 rounded-[14px] border border-border bg-surface text-[14px] text-on-surface outline-none focus:border-primary resize-none w-full">{{ $item->description }}</textarea>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="editing = false"
                                                class="h-9 px-4 rounded-full border border-border bg-white text-[13px] font-semibold text-on-surface cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="submit"
                                                class="h-9 px-4 rounded-full bg-primary text-white text-[13px] font-semibold border-0 cursor-pointer hover:bg-primary-hover">
                                            Simpan Catatan
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@if($canUpdate)
<div id="deleteProgressModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 hidden" role="dialog" aria-modal="true" aria-labelledby="deleteProgressTitle">
    <div class="w-[420px] max-w-[92vw] bg-white rounded-[24px] p-7 shadow-card-hover flex flex-col gap-3">
        <span class="w-[52px] h-[52px] rounded-full bg-error-container text-on-error-container grid place-items-center msr" style="font-size:26px">delete</span>
        <h3 id="deleteProgressTitle" class="m-0 text-[20px] font-bold leading-snug mt-1">
            Hapus catatan status <span id="deleteProgressStatus"></span>?
        </h3>
        <p class="m-0 text-body-md text-on-surface-muted">
            Riwayat pembaruan ini akan dihapus dari linimasa pengerjaan.
        </p>
        <div class="grid grid-cols-2 gap-2.5 mt-3">
            <button type="button" onclick="closeDeleteProgressModal()"
                    class="h-[46px] rounded-full border border-border bg-white text-on-surface font-bold text-[14px] hover:bg-surface cursor-pointer">
                Batal
            </button>
            <form id="deleteProgressForm" method="POST" class="contents">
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
@endif
@endsection

@push('scripts')
@if($canUpdate)
<script>
    function openDeleteProgressModal(id, statusLabel) {
        document.getElementById('deleteProgressStatus').textContent = statusLabel;
        document.getElementById('deleteProgressForm').action = '/work-progress/notes/' + id;
        document.getElementById('deleteProgressModal').classList.remove('hidden');
    }
    function closeDeleteProgressModal() {
        document.getElementById('deleteProgressModal').classList.add('hidden');
    }
    document.getElementById('deleteProgressModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeDeleteProgressModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDeleteProgressModal();
    });
</script>
@endif
@endpush
