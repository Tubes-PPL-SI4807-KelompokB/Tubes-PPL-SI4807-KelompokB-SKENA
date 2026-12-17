@extends('layouts.app')

@section('title', 'Negosiasi Harga — SKENA')

@php
    $currentUser = auth()->user();

    $isProvider = $peran === 'penyedia';

    $rp = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');

    $filters = [
        'semua' => 'Semua',
        'berlangsung' => 'Berlangsung',
        'disepakati' => 'Disepakati',
        'tidak_sepakat' => 'Tidak Sepakat',
    ];

    $tones = [
        'belum_dimulai' => ['Belum Dimulai', '#EEF4F9', '#346284'],
        'berlangsung' => ['Berlangsung', '#E0ECF6', '#346284'],
        'disepakati' => ['Disepakati', '#DCFCE7', '#047857'],
        'tidak_sepakat' => ['Tidak Sepakat', '#FEE2E2', '#B91C1C'],
        'ditarik' => ['Ditarik', '#F1F5F9', '#475569'],
    ];

    $queryParams = function (array $overrides = []) use ($peran, $status, $search) {
        return array_filter(array_merge([
            'peran' => $peran,
            'status' => $status === 'semua' ? null : $status,
            'q' => $search ?: null,
        ], $overrides), fn ($value) => $value !== null && $value !== '');
    };
@endphp

@section('content')

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2.5">

        {{-- Pilihan peran --}}
        <nav class="flex p-1 rounded-full bg-white border border-border"
             aria-label="Lihat negosiasi sebagai">

            @foreach([
                'penyedia' => 'Sebagai Penyedia',
                'pencari' => 'Sebagai Pencari'
            ] as $key => $label)

                <a href="{{ route('negotiations.dashboard', ['peran' => $key]) }}"
                   class="h-[34px] px-[18px] rounded-full text-[14px] font-semibold whitespace-nowrap flex items-center
                   {{ $peran === $key ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-on-surface' }}"
                   @if($peran === $key) aria-current="page" @endif>
                    {{ $label }}
                </a>

            @endforeach

        </nav>

        {{-- Pencarian --}}
        <form method="GET"
              action="{{ route('negotiations.dashboard') }}"
              role="search"
              class="h-11 w-full sm:w-[280px] px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">

            <span class="msr text-on-surface-muted">search</span>

            <label for="negotiationSearch" class="sr-only">
                Cari negosiasi
            </label>

            <input
                id="negotiationSearch"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari negosiasi..."
                class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px] text-on-surface placeholder:text-on-surface-muted"
            >

            <input type="hidden" name="peran" value="{{ $peran }}">

            @if($status !== 'semua')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <button type="submit" class="sr-only">
                Cari
            </button>

        </form>

        {{-- Filter status --}}
        <nav class="flex gap-2 lg:ml-auto max-w-full overflow-x-auto"
             aria-label="Filter status negosiasi">

            @foreach($filters as $key => $label)

                <a href="{{ route('negotiations.dashboard', $queryParams([
                    'status' => $key === 'semua' ? null : $key
                ])) }}"
                   class="h-11 px-5 rounded-full border text-[14px] font-semibold whitespace-nowrap flex items-center
                   {{ $status === $key
                        ? 'bg-primary border-primary text-white'
                        : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}"
                   @if($status === $key) aria-current="page" @endif>

                    {{ $label }}

                </a>

            @endforeach

        </nav>

    </div>

    {{-- Judul halaman --}}
    <div class="pt-10 pb-8">

        <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">
            NEGOSIASI
        </div>

        <div class="flex flex-wrap items-center gap-3 mt-2.5">

            <span class="h-[30px] px-[14px] rounded-full bg-primary text-white text-[13px] font-bold flex items-center">
                PBI-12
            </span>

            <h1 class="text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">
                Manajemen Negosiasi Harga
            </h1>

            <span class="text-[14px] font-semibold text-on-surface-muted">
                Sprint 2
            </span>

        </div>

        <p class="mt-2.5 text-[15px] text-on-surface-muted">
            Kelola penawaran harga antara pencari jasa dan penyedia jasa.
        </p>

    </div>

    {{-- Pesan sukses --}}
    @if(session('success'))

        <div class="mb-6 px-5 py-3.5 rounded-[18px] bg-green-50 border border-green-200 text-green-800 text-sm font-semibold"
             role="status">

            {{ session('success') }}

        </div>

    @endif

    {{-- Pesan error --}}
    @if(session('error'))

        <div class="mb-6 px-5 py-3.5 rounded-[18px] bg-red-50 border border-red-200 text-red-700 text-sm font-semibold"
             role="alert">

            {{ session('error') }}

        </div>

    @endif

    {{-- Daftar negosiasi --}}
    @if($orders->isEmpty())

        <div class="min-h-[420px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">

            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center">
                <span class="msr" style="font-size:30px">handshake</span>
            </span>

            <h2 class="mt-2 text-[18px] font-semibold">
                @if($search !== '')
                    Tidak ada negosiasi yang cocok
                @else
                    Belum Ada Negosiasi
                @endif
            </h2>

            <p class="max-w-[320px] text-[14px] leading-relaxed text-on-surface-muted">
                @if($search !== '')
                    Coba gunakan kata kunci lain atau tampilkan semua negosiasi.
                @else
                    Negosiasi harga dari pesananmu akan muncul di halaman ini.
                @endif
            </p>

            @if($search !== '' || $status !== 'semua')

                <a href="{{ route('negotiations.dashboard', ['peran' => $peran]) }}"
                   class="h-11 px-[22px] mt-2.5 rounded-full border border-border bg-white text-on-surface flex items-center text-[14px] font-semibold">
                    Tampilkan Semua Negosiasi
                </a>

            @else

                <a href="{{ route('orders.index') }}"
                   class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center text-[14px] font-semibold">
                    Lihat Pesanan
                </a>

            @endif

        </div>

    @else

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-[18px]">

            @foreach($orders as $item)

                @php
                    $latestOffer = $item->latest_offer;

                    $negotiationStatus = $item->negotiation_status;

                    [$statusLabel, $statusBg, $statusColor] =
                        $tones[$negotiationStatus] ?? $tones['ditarik'];

                    $otherUser = $isProvider
                        ? $item->seeker
                        : $item->service?->provider;

                    $otherRole = $isProvider ? 'Pencari' : 'Penyedia';

                    $initials = collect(explode(' ', $otherUser?->name ?? 'SKENA'))
                        ->filter()
                        ->take(2)
                        ->map(fn ($word) => strtoupper(substr($word, 0, 1)))
                        ->implode('');

                    $waitingForMe = $item->negotiations->contains(
                        fn ($offer) =>
                            $offer->isPending() &&
                            (int) $offer->pengaju_id !== (int) $currentUser->id
                    );

                    $waitingForOther = $item->negotiations->contains(
                        fn ($offer) =>
                            $offer->isPending() &&
                            (int) $offer->pengaju_id === (int) $currentUser->id
                    );
                @endphp

                <article class="bg-white border border-border rounded-3xl p-6 shadow-sm hover:shadow-md transition-shadow">

                    <div class="flex flex-col gap-4">

                        {{-- Status dan kode pesanan --}}
                        <div class="flex items-center gap-2">

                            <span class="h-7 px-3 rounded-full text-[13px] font-semibold inline-flex items-center gap-2 whitespace-nowrap"
                                  style="background:{{ $statusBg }};color:{{ $statusColor }}">

                                <span class="w-1.5 h-1.5 rounded-full"
                                      style="background:currentColor"></span>

                                {{ $statusLabel }}

                            </span>

                            <span class="flex-1"></span>

                            <span class="text-[13px] text-on-surface-muted whitespace-nowrap">
                                {{ $item->code }}
                            </span>

                        </div>

                        {{-- Nama jasa --}}
                        <h2 class="text-[17px] leading-snug font-semibold">
                            {{ $item->service?->judul ?? 'Jasa tidak tersedia' }}
                        </h2>

                        {{-- Pengguna lainnya --}}
                        <div class="flex items-center gap-2">

                            <span class="w-[30px] h-[30px] rounded-full bg-tint text-primary grid place-items-center text-[11px] font-bold">
                                {{ $initials }}
                            </span>

                            <span class="text-[13px] text-on-surface-muted">
                                {{ $otherUser?->name ?? 'Pengguna SKENA' }}
                                · {{ $otherRole }}
                            </span>

                        </div>

                        {{-- Perbandingan harga --}}
                        <div class="grid grid-cols-2 gap-3 p-4 rounded-[18px] border border-border">

                            <div class="flex flex-col gap-2">

                                <span class="text-[12px] text-on-surface-muted">
                                    Harga Awal
                                </span>

                                <span class="text-[16px] font-semibold text-on-surface-muted line-through">
                                    {{ $rp($item->service?->harga ?? 0) }}
                                </span>

                            </div>

                            <div class="flex flex-col gap-2">

                                <span class="text-[12px] text-on-surface-muted">
                                    Penawaran Terakhir
                                </span>

                                <span class="text-[16px] font-bold">
                                    {{ $latestOffer ? $rp($latestOffer->harga_tawar) : '-' }}
                                </span>

                            </div>

                        </div>

                        {{-- Informasi status --}}
                        <div class="flex gap-2 items-center px-3.5 py-3 rounded-[14px] text-[13px] font-semibold"
                             style="background:{{ $statusBg }};color:{{ $statusColor }}">

                            @if($negotiationStatus === 'belum_dimulai')

                                <span class="msr">handshake</span>

                                Belum ada penawaran. Mulai negosiasi harga.

                            @elseif($negotiationStatus === 'berlangsung')

                                <span class="msr">hourglass_top</span>

                                {{ $waitingForMe ? 'Menunggu tanggapan kamu' : 'Menunggu tanggapan pihak lain' }}

                            @elseif($negotiationStatus === 'disepakati')

                                <span class="msr">check_circle</span>

                                Harga final {{ $rp($item->harga_final) }}

                            @elseif($negotiationStatus === 'tidak_sepakat')

                                <span class="msr">cancel</span>

                                Penawaran tidak disepakati

                            @else

                                <span class="msr">undo</span>

                                Penawaran telah ditarik

                            @endif

                        </div>

                        {{-- Tombol negosiasi --}}
                        @if($latestOffer)

                            <a href="{{ route('negotiations.show', $latestOffer) }}"
                            class="h-10 px-[18px] rounded-full bg-tint text-primary border border-tint hover:bg-primary hover:text-white flex items-center justify-center text-[14px] font-semibold transition-colors self-start">

                                <span class="msr mr-1.5">open_in_new</span>
                                Buka Negosiasi

                            </a>

                        @else

                            <a href="{{ route('orders.negotiations.create', $item) }}"
                            class="h-10 px-[18px] rounded-full bg-primary hover:bg-primary-hover text-white flex items-center justify-center text-[14px] font-semibold transition-colors self-start">

                                <span class="msr mr-1.5">handshake</span>
                                Mulai Negosiasi

                            </a>

                        @endif

                    </div>

                </article>

            @endforeach

        </div>

        {{-- Pagination --}}
        @if($orders->hasPages())

            <div class="mt-8">
                {{ $orders->links() }}
            </div>

        @endif

    @endif

@endsection
