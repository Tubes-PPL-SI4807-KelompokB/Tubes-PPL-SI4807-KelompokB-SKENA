@extends('layouts.app')

@section('title', ($canUpdate ? 'Perbarui Status Pengerjaan' : 'Pantau Status Pengerjaan') . ' | SKENA')

@section('content')
@php
    $WP    = \App\Models\WorkProgress::class;
    $steps = [
        'Menunggu',
        $currentStatus === $WP::STATUS_REVISI ? 'Revisi' : 'Dikerjakan',
        'Ditinjau Klien',
        'Selesai',
    ];
    $activeIndex  = (new $WP(['status' => $currentStatus]))->stepNumber() - 1;
    $isDone       = $currentStatus === $WP::STATUS_SELESAI;
    $revLeft      = max(0, $revisionLimit - $revisionsUsed);
    $revText      = $revisionLimit === 0 ? 'Jasa ini tanpa revisi' : "Revisi terpakai {$revisionsUsed} dari {$revisionLimit}";
    $lastRevision = $order->workProgresses->firstWhere('status', $WP::STATUS_REVISI);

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
            : 'Pantau progres, lalu tinjau hasilnya: setujui atau minta revisi.' }}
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
            @foreach($steps as $idx => $label)
                @php
                    $stepDone = $idx < $activeIndex || ($isDone && $idx === $activeIndex);
                    $isCurr   = !$stepDone && $idx === $activeIndex;
                @endphp
                <div role="listitem" class="relative flex-1 flex flex-col items-center gap-2">
                    @if(!$loop->last)
                        <span class="hidden sm:block absolute top-[13px] left-[calc(50%+18px)] right-[calc(-50%+18px)] h-[2px] {{ $idx < $activeIndex ? 'bg-primary' : 'bg-border' }}"></span>
                    @endif

                    @if($stepDone)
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

                    <span class="text-[13px] font-semibold text-center {{ ($stepDone || $isCurr) ? ($isCurr ? 'text-primary-hover' : 'text-on-surface') : 'text-on-surface-muted' }}">
                        {{ $label }}
                    </span>
                </div>
            @endforeach
        </div>

        <div class="h-px bg-border"></div>

        @if($canUpdate)
            {{-- ── Penyedia ──────────────────────────────────────────── --}}
            @if($isDone)
                <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-success-container text-on-success-container text-[14px]">
                    <span class="msr shrink-0" style="font-size:20px" aria-hidden="true">task_alt</span>
                    <span>Pencari jasa sudah menyetujui hasilnya. Pesanan selesai.</span>
                </div>
            @elseif($delivery)
                <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-tint text-on-surface-variant text-[14px]">
                    <span class="msr text-primary shrink-0" style="font-size:20px" aria-hidden="true">hourglass_top</span>
                    <span>
                        Hasil sudah dikirim dan sedang ditinjau pencari jasa. Kamu akan mendapat notifikasi saat hasilnya disetujui atau diminta revisi.
                        <span class="block mt-1 text-[13px] text-on-surface-muted">{{ $revText }}.</span>
                    </span>
                </div>
            @else
                @if($currentStatus === $WP::STATUS_REVISI && $lastRevision)
                    <div class="flex flex-col gap-1.5 px-4 py-3.5 rounded-[18px] bg-warning-container text-on-warning-container">
                        <div class="flex items-center gap-2 font-bold text-[14px]">
                            <span class="msr" style="font-size:20px" aria-hidden="true">edit_note</span>
                            {{ $lastRevision->title }} diminta
                        </div>
                        <p class="m-0 text-[14px] whitespace-pre-line break-words">{{ $lastRevision->description }}</p>
                    </div>
                @endif

                <div class="text-label-sm text-primary tracking-widest uppercase">PERBARUI PROGRES</div>

                <form method="POST" action="{{ route('work-progress.update', $order->id) }}" class="flex flex-col gap-4">
                    @csrf
                    @method('PATCH')

                    <label class="flex flex-col gap-2">
                        <span class="font-semibold text-[14px] text-on-surface">Status</span>
                        <select name="status"
                                class="h-12 px-5 rounded-full border border-border bg-white text-[15px] text-on-surface outline-none focus:border-primary w-full">
                            @foreach($WP::PROVIDER_STATUSES as $val)
                                <option value="{{ $val }}" @selected(old('status', $currentStatus) === $val)>{{ $WP::LABELS[$val] }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <span class="text-[13px] text-on-error-container">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="font-semibold text-[14px] text-on-surface">Catatan</span>
                        <textarea name="description" rows="2" maxlength="1000"
                                  placeholder="Tuliskan perkembangan pengerjaan untuk pencari jasa…"
                                  class="px-5 py-3.5 rounded-[20px] border border-border bg-white text-[15px] text-on-surface outline-none focus:border-primary resize-none w-full">{{ old('status') ? old('description') : '' }}</textarea>
                    </label>

                    <button type="submit" @disabled(!$isPaid)
                            class="h-11 px-[22px] rounded-full font-bold text-[14px] inline-flex items-center justify-center gap-1.5 self-end transition-colors
                                {{ $isPaid ? 'border border-border bg-white text-on-surface hover:border-secondary cursor-pointer' : 'bg-border text-on-surface-muted cursor-not-allowed' }}">
                        <span class="msr" style="font-size:20px" aria-hidden="true">update</span>
                        Perbarui Progres
                    </button>
                </form>

                <div class="h-px bg-border"></div>

                <div class="flex items-center gap-2">
                    <div class="text-label-sm text-primary tracking-widest uppercase">KIRIM HASIL PEKERJAAN</div>
                    <span class="flex-1"></span>
                    <span class="text-[13px] text-on-surface-muted">{{ $revText }}</span>
                </div>

                <form method="POST" action="{{ route('work-progress.deliver', $order->id) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
                    @csrf

                    <label class="flex flex-col gap-2">
                        <span class="font-semibold text-[14px] text-on-surface">File hasil <span class="font-normal text-on-surface-muted">(opsional)</span></span>
                        <input type="file" name="file"
                               accept="{{ collect($WP::ATTACHMENT_MIMES)->map(fn ($m) => '.' . $m)->implode(',') }}"
                               class="block w-full text-[14px] text-on-surface file:mr-3 file:h-10 file:px-4 file:rounded-full file:border-0 file:bg-tint file:text-primary file:font-semibold file:cursor-pointer"
                               @error('file') aria-invalid="true" aria-describedby="file_err" @else aria-describedby="file_hint" @enderror>
                        @error('file')
                            <span id="file_err" class="text-[13px] text-on-error-container">{{ $message }}</span>
                        @else
                            <span id="file_hint" class="text-[13px] text-on-surface-muted">PDF, gambar, ZIP/RAR, Office, atau MP4, maksimal 10 MB. File lebih besar? Tempel tautannya di keterangan.</span>
                        @enderror
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="font-semibold text-[14px] text-on-surface">Keterangan hasil</span>
                        <textarea name="description" rows="3" maxlength="1000" required
                                  placeholder="Mis. Final 12 slide sudah jadi. Tautan Google Drive: https://…"
                                  class="px-5 py-3.5 rounded-[20px] border bg-white text-[15px] text-on-surface outline-none focus:border-primary resize-none w-full {{ $errors->has('description') && !old('status') ? 'border-error' : 'border-border' }}"
                                  @if($errors->has('description') && !old('status')) aria-invalid="true" aria-describedby="deliver_desc_err" @endif>{{ old('status') ? '' : old('description') }}</textarea>
                        @if($errors->has('description') && !old('status'))
                            <span id="deliver_desc_err" class="text-[13px] text-on-error-container">{{ $errors->first('description') }}</span>
                        @endif
                    </label>

                    <button type="submit" @disabled(!$isPaid) data-loading="Mengirim…"
                            class="h-11 px-[22px] rounded-full font-bold text-[14px] inline-flex items-center justify-center gap-1.5 self-end transition-colors
                                {{ $isPaid ? 'bg-primary text-white hover:bg-primary-hover cursor-pointer' : 'bg-border text-on-surface-muted cursor-not-allowed' }}">
                        <span class="msr" style="font-size:20px" aria-hidden="true">send</span>
                        Kirim Hasil ke Pencari
                    </button>
                </form>

                <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-tint text-on-surface-variant text-[13px]">
                    <span class="msr text-primary shrink-0" style="font-size:20px" aria-hidden="true">info</span>
                    <span>Pesanan baru selesai setelah pencari jasa menyetujui hasilmu. Pencari bisa meminta revisi sesuai batas revisi jasamu.</span>
                </div>
            @endif
        @elseif($isSeeker && $delivery)
            {{-- ── Pencari jasa: tinjau hasil ─────────────────────────── --}}
            <div x-data="{ revise: {{ $errors->has('reason') ? 'true' : 'false' }}, approve: false }" class="flex flex-col gap-4">
                <div class="flex flex-col gap-2 px-5 py-4 rounded-[18px] border border-primary/30 bg-tint">
                    <div class="flex items-center gap-2 font-bold text-[16px] text-on-surface">
                        <span class="msr text-primary" style="font-size:22px" aria-hidden="true">inventory_2</span>
                        Hasil pekerjaan siap ditinjau
                    </div>
                    <p class="m-0 text-[14px] text-on-surface whitespace-pre-line break-words">{{ $delivery->description }}</p>
                    @if($delivery->hasAttachment())
                        <a href="{{ route('work-progress.download', $delivery->id) }}" class="self-start inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-white border border-border text-[14px] font-semibold text-primary hover:border-secondary">
                            <span class="msr" style="font-size:18px" aria-hidden="true">download</span>
                            Unduh {{ $delivery->attachmentDownloadName() }}
                        </a>
                    @endif
                    <span class="text-[12px] text-on-surface-muted">Dikirim {{ $delivery->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</span>
                </div>

                <div class="flex flex-wrap gap-2.5 justify-end">
                    @if($revLeft > 0)
                        <button type="button" @click="revise = !revise" :aria-expanded="revise.toString()"
                                class="h-11 px-5 rounded-full border border-border bg-white text-on-surface hover:border-secondary text-[14px] font-bold inline-flex items-center gap-1.5">
                            <span class="msr" style="font-size:18px" aria-hidden="true">edit_note</span>
                            Minta Revisi
                        </button>
                    @endif
                    <button type="button" @click="approve = true"
                            class="h-11 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center gap-1.5">
                        <span class="msr" style="font-size:18px" aria-hidden="true">task_alt</span>
                        Setujui Hasil
                    </button>
                </div>

                <p class="m-0 text-[13px] text-on-surface-muted text-right">
                    @if($revisionLimit === 0)
                        Jasa ini tidak menyediakan revisi. Hubungi penyedia lewat
                        <a href="{{ route('messages.index', ['order_id' => $order->id]) }}" class="font-semibold text-primary hover:underline">Chat</a> bila ada yang perlu dibahas.
                    @elseif($revLeft === 0)
                        Batas revisi ({{ $revisionLimit }} kali) sudah habis. Hubungi penyedia lewat
                        <a href="{{ route('messages.index', ['order_id' => $order->id]) }}" class="font-semibold text-primary hover:underline">Chat</a> bila masih ada yang perlu dibahas.
                    @else
                        Sisa revisi: {{ $revLeft }} dari {{ $revisionLimit }}.
                    @endif
                </p>

                @if($revLeft > 0)
                    <form x-show="revise" x-cloak method="POST" action="{{ route('work-progress.revision', $order->id) }}" class="flex flex-col gap-3 px-5 py-4 rounded-[18px] bg-surface border border-border">
                        @csrf
                        <label class="flex flex-col gap-2">
                            <span class="font-semibold text-[14px] text-on-surface">Apa yang perlu direvisi? <span class="font-normal text-on-surface-muted">(revisi {{ $revisionsUsed + 1 }} dari {{ $revisionLimit }})</span></span>
                            <textarea name="reason" rows="3" maxlength="1000" required
                                      placeholder="Mis. Ganti warna slide 3–5 jadi biru dan perbesar font judul."
                                      class="px-5 py-3.5 rounded-[20px] border bg-white text-[15px] text-on-surface outline-none focus:border-primary resize-none w-full {{ $errors->has('reason') ? 'border-error' : 'border-border' }}"
                                      @error('reason') aria-invalid="true" aria-describedby="reason_err" @enderror>{{ old('reason') }}</textarea>
                            @error('reason')
                                <span id="reason_err" class="text-[13px] text-on-error-container">{{ $message }}</span>
                            @enderror
                        </label>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="revise = false" class="h-10 px-4 rounded-full border border-border bg-white text-[13px] font-semibold">Batal</button>
                            <button type="submit" data-loading="Mengirim…" class="h-10 px-4 rounded-full bg-primary hover:bg-primary-hover text-white text-[13px] font-bold">Kirim Permintaan Revisi</button>
                        </div>
                    </form>
                @elseif($errors->has('reason'))
                    <p class="m-0 text-[13px] text-on-error-container text-right">{{ $errors->first('reason') }}</p>
                @endif

                {{-- Dialog konfirmasi setujui --}}
                <div x-show="approve" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="approve = false" @keydown.escape.window="approve = false">
                    <div x-trap.noscroll.inert="approve" role="alertdialog" aria-modal="true" aria-labelledby="approveTitle" aria-describedby="approveDesc"
                         class="w-full max-w-[420px] bg-white rounded-3xl p-6 flex flex-col gap-2">
                        <h3 id="approveTitle" class="m-0 text-[20px] leading-[1.3] font-bold">Setujui hasil pesanan {{ $order->code }}?</h3>
                        <p id="approveDesc" class="m-0 text-[14px] text-on-surface-muted">
                            Pesanan akan ditandai selesai dan kamu tidak bisa meminta revisi lagi. Pastikan hasilnya sudah sesuai.
                        </p>
                        <form method="POST" action="{{ route('work-progress.approve', $order->id) }}" class="grid grid-cols-2 gap-2.5 mt-3.5">
                            @csrf
                            <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="approve = false">Batal</button>
                            <button type="submit" class="h-[46px] rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">Setujui Hasil</button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            {{-- ── Pencari jasa: memantau ─────────────────────────────── --}}
            <div class="flex gap-2.5 items-start px-4 py-3 rounded-[18px] bg-tint text-on-surface-variant text-[13px]">
                <span class="msr text-primary shrink-0" style="font-size:20px" aria-hidden="true">visibility</span>
                <span>
                    @if($isDone)
                        Kamu sudah menyetujui hasil pesanan ini.
                    @elseif($currentStatus === $WP::STATUS_REVISI)
                        Permintaan revisimu sedang dikerjakan penyedia. Kamu akan diberi tahu saat hasil revisi dikirim.
                    @else
                        Penyedia sedang mengerjakan pesananmu. Setelah hasil dikirim, kamu bisa menyetujui atau meminta revisi di sini.
                    @endif
                    {{ $revisionLimit === 0 ? 'Jasa ini tanpa revisi.' : "Sisa revisi: {$revLeft} dari {$revisionLimit}." }}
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
                                    {{ $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                </span>

                                @if($canUpdate && $item->isEditableNote())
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

                            @if($item->title && $item->title !== $item->statusLabel())
                                <div class="text-[13px] font-semibold text-on-surface">{{ $item->title }}<span class="font-normal text-on-surface-muted"> · {{ $item->updater?->name }}</span></div>
                            @endif
                            <p x-show="!editing" class="m-0 text-[14px] text-on-surface leading-relaxed whitespace-pre-line break-words">{{ $item->description ?: 'Status diperbarui menjadi ' . $item->statusLabel() . '.' }}</p>
                            @if($item->hasAttachment())
                                <a href="{{ route('work-progress.download', $item->id) }}" class="self-start inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full border border-border bg-white text-[13px] font-semibold text-primary hover:border-secondary">
                                    <span class="msr" style="font-size:18px" aria-hidden="true">download</span>
                                    Unduh {{ $item->attachmentDownloadName() }}
                                </a>
                            @endif

                            @if($canUpdate && $item->isEditableNote())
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
