@extends('layouts.app')

@section('title', 'Detail Negosiasi — SKENA')

@php
    $user = auth()->user();

    $rp = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');

    $acceptedOffer = $negotiations->first(
        fn ($offer) => $offer->status === \App\Models\Negotiation::STATUS_ACCEPTED
    );

    $hasPendingOffer = $negotiations->contains(
        fn ($offer) => $offer->isPending()
    );

    $hasHistory = $negotiations->isNotEmpty();

    $isSeeker = $order->isSeeker($user);

    $otherUser = $isSeeker
        ? $order->service?->provider
        : $order->seeker;

    $otherRole = $isSeeker ? 'Penyedia Jasa' : 'Pencari Jasa';

    $initials = collect(explode(' ', $otherUser?->name ?? 'SKENA'))
        ->filter()
        ->take(2)
        ->map(fn ($word) => strtoupper(substr($word, 0, 1)))
        ->implode('');

    $canShowPayment = $acceptedOffer
        && $isSeeker
        && (!$order->payment || $order->payment->status !== \App\Models\Payment::STATUS_LUNAS);
@endphp

@section('content')

<div class="space-y-7">

    {{-- Breadcrumb --}}
    <div>
        <a href="{{ route('negotiations.dashboard') }}"
           class="inline-flex items-center gap-2 text-sm text-on-surface-muted hover:text-primary font-semibold">
            <span class="msr">arrow_back</span>
            Kembali ke Daftar Negosiasi
        </a>
    </div>

    {{-- Judul --}}
    <div>
        <div class="text-[11px] font-bold tracking-[0.06em] text-primary">
            NEGOSIASI
        </div>

        <div class="flex flex-wrap items-center gap-3 mt-2.5">
            <span class="h-[30px] px-[14px] rounded-full bg-primary text-white text-[13px] font-bold flex items-center">
                PBI-12
            </span>

            <h1 class="text-[26px] sm:text-[32px] leading-tight font-bold">
                Manajemen Negosiasi Harga
            </h1>

            <span class="text-sm font-semibold text-on-surface-muted">
                Sprint 2
            </span>
        </div>

        <p class="mt-2 text-sm text-on-surface-muted">
            Lihat riwayat penawaran dan lakukan negosiasi harga bersama pihak lainnya.
        </p>
    </div>

    {{-- Flash message --}}
    @if(session('success'))
        <div class="px-5 py-3.5 rounded-[18px] bg-green-50 border border-green-200 text-green-800 text-sm font-semibold"
             role="status">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="px-5 py-3.5 rounded-[18px] bg-red-50 border border-red-200 text-red-700 text-sm font-semibold"
             role="alert">
            {{ session('error') }}
        </div>
    @endif

    {{-- Error validasi --}}
    @if($errors->any())
        <div class="px-5 py-3.5 rounded-[18px] bg-red-50 border border-red-200 text-red-700 text-sm"
             role="alert">
            <p class="font-semibold mb-2">Periksa kembali data penawaran:</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan pesanan dan riwayat --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-[18px] items-start">

        {{-- Ringkasan pesanan --}}
        <section class="bg-white border border-border rounded-3xl p-6 sm:p-7 shadow-sm space-y-5">

            <div class="text-[11px] font-bold tracking-[0.06em] text-primary">
                RINGKASAN PESANAN
            </div>

            <div class="flex gap-4 items-center">

                <div class="w-[76px] h-[76px] flex-none rounded-2xl bg-tint text-primary grid place-items-center">
                    <span class="msr" style="font-size:32px">design_services</span>
                </div>

                <div class="min-w-0">
                    @if($order->service?->category)
                        <span class="inline-flex px-3 py-1 rounded-full bg-tint text-primary text-xs font-semibold mb-2">
                            {{ $order->service->category->nama_kategori }}
                        </span>
                    @endif

                    <h2 class="text-lg font-semibold leading-snug">
                        {{ $order->service?->judul ?? 'Jasa tidak tersedia' }}
                    </h2>

                    <p class="text-sm text-on-surface-muted mt-1">
                        {{ $order->code }} · {{ $otherUser?->name ?? 'Pengguna SKENA' }}
                    </p>
                </div>

            </div>

            <div class="h-px bg-border"></div>

            <div class="flex justify-between gap-4 text-sm">
                <span class="text-on-surface-muted">Penyedia jasa</span>
                <span class="font-semibold text-right">
                    {{ $order->service?->provider?->name ?? '-' }}
                </span>
            </div>

            <div class="flex justify-between gap-4 text-sm">
                <span class="text-on-surface-muted">Pencari jasa</span>
                <span class="font-semibold text-right">
                    {{ $order->seeker?->name ?? '-' }}
                </span>
            </div>

            <div class="flex justify-between gap-4 text-sm">
                <span class="text-on-surface-muted">Tanggal pesanan</span>
                <span class="font-semibold text-right">
                    {{ $order->created_at?->translatedFormat('j M Y, H:i') ?? '-' }}
                </span>
            </div>

            @if($order->serviceRequest?->kebutuhan)
                <div class="flex flex-col gap-2 text-sm">
                    <span class="text-on-surface-muted">Lingkup kebutuhan</span>
                    <p class="p-4 rounded-xl bg-surface text-on-surface leading-relaxed whitespace-pre-line">
                        {{ $order->serviceRequest->kebutuhan }}
                    </p>
                </div>
            @endif

            <div class="h-px bg-border"></div>

            {{-- Perbandingan harga --}}
            <div class="text-[11px] font-bold tracking-[0.06em] text-primary">
                PERBANDINGAN HARGA
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

                <div class="p-4 rounded-2xl border border-border">
                    <p class="text-xs text-on-surface-muted">Harga Awal</p>
                    <p class="text-lg font-semibold mt-2 text-on-surface-muted">
                        {{ $rp($order->service?->harga ?? 0) }}
                    </p>
                </div>

                <div class="p-4 rounded-2xl border border-border bg-tint">
                    <p class="text-xs text-on-surface-muted">Penawaran Terakhir</p>
                    <p class="text-lg font-bold mt-2 text-primary">
                        {{ $latestOffer ? $rp($latestOffer->harga_tawar) : '-' }}
                    </p>
                </div>

                <div class="p-4 rounded-2xl border border-dashed border-border">
                    <p class="text-xs text-on-surface-muted">Harga Final</p>
                    <p class="text-sm font-semibold mt-2">
                        @if($acceptedOffer)
                            {{ $rp($order->harga_final) }}
                        @else
                            Belum disepakati
                        @endif
                    </p>
                </div>

            </div>

            <div class="flex gap-2 items-start p-4 rounded-2xl bg-tint text-on-surface-variant text-sm leading-relaxed">
                <span class="msr text-primary text-xl">info</span>
                <p>
                    Harga final mengikuti penawaran yang disetujui kedua pihak.
                    Setelah disepakati, pencari jasa dapat melanjutkan ke pembayaran.
                </p>
            </div>

        </section>

        {{-- Riwayat penawaran --}}
        <section class="bg-white border border-border rounded-3xl p-6 sm:p-7 shadow-sm">

            <div class="flex items-center gap-3 mb-6">
                <h2 class="text-[11px] font-bold tracking-[0.06em] text-primary">
                    UTAS PENAWARAN
                </h2>

                <span class="flex-1"></span>

                @if($acceptedOffer)
                    <span class="px-3 py-1.5 rounded-full bg-green-100 text-green-800 text-xs font-semibold">
                        Disepakati
                    </span>
                @elseif($hasPendingOffer)
                    <span class="px-3 py-1.5 rounded-full bg-tint text-primary text-xs font-semibold">
                        Berlangsung
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-full bg-surface text-on-surface-muted text-xs font-semibold">
                        Tidak aktif
                    </span>
                @endif
            </div>

            @forelse($negotiations as $offer)

                @php
                    $isMine = $offer->isOwnedBy($user);

                    $offerStatusTones = [
                        'pending' => ['Menunggu', '#EEF4F9', '#475569'],
                        'accepted' => ['Disepakati', '#DCFCE7', '#047857'],
                        'rejected' => ['Ditolak', '#FEE2E2', '#B91C1C'],
                        'withdrawn' => ['Ditarik', '#F1F5F9', '#475569'],
                    ];

                    [$offerStatusLabel, $offerBg, $offerColor] =
                        $offerStatusTones[$offer->status] ?? $offerStatusTones['pending'];
                @endphp

                <article class="mb-5 rounded-[18px] p-4 sm:p-5 {{ $isMine ? 'ml-5 sm:ml-10' : 'mr-5 sm:mr-10' }}"
                         style="background:#EEF4F9">

                    {{-- Identitas pengaju dan waktu --}}
                    <div class="flex flex-wrap items-center gap-3">

                        <span class="w-9 h-9 rounded-full bg-white text-primary grid place-items-center font-bold text-xs">
                            {{ strtoupper(substr($offer->pengaju?->name ?? 'S', 0, 2)) }}
                        </span>

                        <div class="min-w-0">
                            <p class="font-semibold text-sm">
                                {{ $isMine ? 'Kamu' : ($offer->pengaju?->name ?? 'Pengguna SKENA') }}
                            </p>

                            <p class="text-xs text-on-surface-muted">
                                {{ $offer->created_at?->translatedFormat('j M, H:i') }}
                            </p>
                        </div>

                        <span class="flex-1"></span>

                        <span class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap"
                              style="background:{{ $offerBg }};color:{{ $offerColor }}">
                            {{ $offerStatusLabel }}
                        </span>

                    </div>

                    <p class="mt-4 text-xl font-bold">
                        {{ $rp($offer->harga_tawar) }}
                    </p>

                    @if($offer->catatan)
                        <p class="mt-2 text-sm leading-relaxed text-on-surface whitespace-pre-line">
                            {{ $offer->catatan }}
                        </p>
                    @endif

                    {{-- Aksi untuk penawaran milik pihak lain --}}
                    @if($offer->isPending() && !$isMine && $canNegotiate)

                        <div class="flex flex-wrap gap-2 mt-4">

                            <form method="POST"
                                  action="{{ route('negotiations.update', $offer) }}">
                                @csrf
                                @method('PATCH')

                                <input type="hidden" name="action" value="accept">

                                <button type="submit"
                                        onclick="return confirm('Setujui penawaran ini? Harga final pesanan akan berubah.')"
                                        class="h-10 px-5 rounded-full bg-primary hover:bg-primary-hover text-white font-semibold text-sm">
                                    Setujui
                                </button>
                            </form>

                            <form method="POST"
                                  action="{{ route('negotiations.update', $offer) }}">
                                @csrf
                                @method('PATCH')

                                <input type="hidden" name="action" value="reject">

                                <button type="submit"
                                        onclick="return confirm('Tolak penawaran ini?')"
                                        class="h-10 px-5 rounded-full border border-border bg-white text-on-surface font-semibold text-sm">
                                    Tolak
                                </button>
                            </form>

                        </div>

                    @endif

                    {{-- Aksi untuk penawaran sendiri --}}
                    @if($offer->isPending() && $isMine && $canNegotiate)

                        <div class="flex flex-wrap gap-2 mt-4">

                            <a href="{{ route('negotiations.edit', $offer) }}"
                               class="h-10 px-5 rounded-full border border-border bg-white text-on-surface font-semibold text-sm flex items-center gap-1">
                                <span class="msr">edit</span>
                                Ubah
                            </a>

                            <form method="POST"
                                  action="{{ route('negotiations.destroy', $offer) }}">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        onclick="return confirm('Tarik penawaran ini? Riwayatnya tetap tersimpan.')"
                                        class="h-10 px-5 rounded-full border border-red-200 bg-white text-red-700 font-semibold text-sm">
                                    Tarik Penawaran
                                </button>
                            </form>

                        </div>

                    @endif

                </article>

            @empty

                <div class="py-12 flex flex-col items-center text-center gap-3">

                    <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center">
                        <span class="msr" style="font-size:30px">handshake</span>
                    </span>

                    <h3 class="font-semibold text-lg">
                        Belum Ada Negosiasi
                    </h3>

                    <p class="max-w-[300px] text-sm text-on-surface-muted leading-relaxed">
                        Kirim penawaran harga pertama untuk memulai negosiasi pesanan ini.
                    </p>

                </div>

            @endforelse

        </section>

    </div>

    {{-- Hasil negosiasi disepakati --}}
    @if($acceptedOffer)

        <section class="bg-white border border-green-200 rounded-3xl p-6 sm:p-8">

            <div class="flex flex-col sm:flex-row sm:items-center gap-5">

                <span class="w-14 h-14 rounded-full bg-green-100 text-green-700 grid place-items-center flex-none">
                    <span class="msr" style="font-size:30px">handshake</span>
                </span>

                <div class="flex-1">
                    <h2 class="text-xl font-bold">
                        Harga Final Disepakati: {{ $rp($order->harga_final) }}
                    </h2>

                    <p class="mt-1 text-sm text-on-surface-muted">
                        {{ $order->service?->judul }} ·
                        {{ $otherUser?->name ?? 'Pengguna SKENA' }}
                    </p>
                </div>

                @if($canShowPayment)
                    <a href="{{ route('payments.create', ['order_id' => $order->id]) }}"
                       class="h-11 px-6 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center justify-center gap-2 font-semibold text-sm">
                        <span class="msr">arrow_forward</span>
                        Lanjut ke Pembayaran
                    </a>
                @endif

            </div>

        </section>

    @elseif($hasHistory && !$hasPendingOffer)

        <section class="bg-white border border-red-200 rounded-3xl p-6 sm:p-8">

            <div class="flex items-center gap-4">

                <span class="w-14 h-14 rounded-full bg-red-100 text-red-700 grid place-items-center flex-none">
                    <span class="msr" style="font-size:30px">cancel</span>
                </span>

                <div>
                    <h2 class="text-xl font-bold">
                        Belum Ada Kesepakatan
                    </h2>

                    <p class="mt-1 text-sm text-on-surface-muted">
                        Semua penawaran sebelumnya sudah ditolak atau ditarik.
                        Kamu masih dapat mengirim penawaran baru selama pesanan dapat dinegosiasikan.
                    </p>
                </div>

            </div>

        </section>

    @endif

    {{-- Form penawaran baru atau tawar balik --}}
    @if($canCreateOffer)

        <section class="bg-white border border-border rounded-3xl p-6 sm:p-7 shadow-sm">

            <div class="text-[11px] font-bold tracking-[0.06em] text-primary mb-5">
                {{ $waitingForMe ? 'TAWAR BALIK' : 'KIRIM PENAWARAN' }}
            </div>

            <form method="POST"
                  action="{{ route('orders.negotiations.store', $order) }}"
                  class="space-y-5">

                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-[200px_1fr] gap-4">

                    <div>
                        <label for="harga_tawar" class="block text-sm font-semibold mb-2">
                            Harga Penawaran (Rp)
                        </label>

                        <input
                            id="harga_tawar"
                            type="number"
                            name="harga_tawar"
                            min="1"
                            step="0.01"
                            required
                            value="{{ old('harga_tawar') }}"
                            placeholder="Contoh: 40000"
                            class="w-full h-12 px-5 rounded-full border border-border bg-white text-sm focus:outline-none focus:border-primary"
                        >

                        @error('harga_tawar')
                            <p class="text-xs text-red-600 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="catatan" class="block text-sm font-semibold mb-2">
                            Catatan (Opsional)
                        </label>

                        <input
                            id="catatan"
                            type="text"
                            name="catatan"
                            maxlength="1000"
                            value="{{ old('catatan') }}"
                            placeholder="Tuliskan alasan atau rincian penawaran..."
                            class="w-full h-12 px-5 rounded-full border border-border bg-white text-sm focus:outline-none focus:border-primary"
                        >

                        @error('catatan')
                            <p class="text-xs text-red-600 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="flex justify-end">

                    <button type="submit"
                            class="h-11 px-6 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-2 text-sm font-bold">

                        <span class="msr">send</span>
                        Kirim Penawaran

                    </button>

                </div>

            </form>

        </section>

    @elseif($editing)

        {{-- Form edit penawaran --}}
        <section class="bg-white border border-border rounded-3xl p-6 sm:p-7 shadow-sm">

            <div class="text-[11px] font-bold tracking-[0.06em] text-primary mb-5">
                UBAH PENAWARAN SENDIRI
            </div>

            <form method="POST"
                  action="{{ route('negotiations.update', $editing) }}"
                  class="space-y-5">

                @csrf
                @method('PUT')

                <input type="hidden" name="action" value="edit">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div>
                        <label for="harga_tawar" class="block text-sm font-semibold mb-2">
                            Harga Penawaran (Rp)
                        </label>

                        <input
                            id="harga_tawar"
                            type="number"
                            name="harga_tawar"
                            min="1"
                            step="0.01"
                            required
                            value="{{ old('harga_tawar', $editing->harga_tawar) }}"
                            class="w-full h-12 px-5 rounded-full border border-border bg-white text-sm focus:outline-none focus:border-primary"
                        >
                    </div>

                    <div>
                        <label for="catatan" class="block text-sm font-semibold mb-2">
                            Catatan
                        </label>

                        <input
                            id="catatan"
                            type="text"
                            name="catatan"
                            maxlength="1000"
                            value="{{ old('catatan', $editing->catatan) }}"
                            class="w-full h-12 px-5 rounded-full border border-border bg-white text-sm focus:outline-none focus:border-primary"
                        >
                    </div>

                </div>

                <div class="flex justify-end gap-2">

                    <a href="{{ route('negotiations.show', $editing) }}"
                       class="h-11 px-5 rounded-full border border-border flex items-center text-sm font-semibold">
                        Batal
                    </a>

                    <button type="submit"
                            class="h-11 px-6 rounded-full bg-primary hover:bg-primary-hover text-white text-sm font-bold">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </section>

    @endif

</div>

@endsection
