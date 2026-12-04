@extends('layouts.app')
@section('title', ($mode === 'penyedia' ? 'Dashboard Penghasilan' : 'Dashboard Pengeluaran') . ' — SKENA')

{{--
    FR-04 Dashboard Transaksi dan Penghasilan — sesuai Claude Design "FR-04 Dashboard Transaksi":
    f04-1 penghasilan (mode penyedia), f04-2 pengeluaran (mode pencari), f04-3 kosong & grafik tanpa data.
    Total, jumlah, rata-rata, dan grafik hanya menghitung pembayaran Lunas (PBI-13).
--}}

@php
    $penyedia = $mode === 'penyedia';
    $kicker   = 'text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary';
    $card     = 'bg-white border border-border rounded-3xl p-6 shadow-card min-w-0';
    $rp       = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $rpShort  = fn ($n) => $n >= 1000000 ? 'Rp' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . 'jt'
                         : ($n >= 1000 ? 'Rp' . number_format($n / 1000, 0, ',', '.') . 'rb' : 'Rp' . $n);
    $initials = fn (?string $name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    $url      = fn (array $o = []) => route('transactions.index', array_merge(['mode' => $mode, 'periode' => $periodKey], $o));
    $periodLabel = \App\Http\Controllers\TransactionDashboardController::PERIODS[$periodKey];
    $range    = $period['start']->translatedFormat('j M') . ' – ' . $period['end']->translatedFormat('j M Y');
    $compare  = $periodKey === 'tahun' ? 'tahun lalu' : strtolower($periodLabel) . ' sebelumnya';
    $stats = [
        [$penyedia ? 'TOTAL PENGHASILAN' : 'TOTAL PENGELUARAN', $penyedia ? 'payments' : 'account_balance_wallet', $rp($total),
            $change === null ? 'Belum ada data ' . $compare : ($change === 0 ? 'Sama dengan ' . $compare : ($change > 0 ? 'Naik ' : 'Turun ') . abs($change) . '% dari ' . $compare)],
        ['JUMLAH TRANSAKSI', 'receipt_long', $count, $weekCount . ' transaksi minggu ini'],
        ['RATA-RATA PER TRANSAKSI', 'functions', $rp($average), 'Total dibagi jumlah transaksi'],
    ];
    $lastWithData = collect($chart['bars'])->keys()->filter(fn ($i) => $chart['bars'][$i]['current'] > 0)->last();
@endphp

@section('content')
<div>
    {{-- Toolbar: mode + periode --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <nav class="inline-flex gap-0.5 p-[3px] h-11 items-center rounded-full bg-white border border-border max-w-full overflow-x-auto" aria-label="Mode dashboard">
            @foreach(\App\Http\Controllers\TransactionDashboardController::MODES as $key => $label)
                <a href="{{ $url(['mode' => $key, 'page' => null]) }}"
                   class="h-9 px-[18px] rounded-full flex items-center text-[14px] font-semibold whitespace-nowrap {{ $mode === $key ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-on-surface' }}"
                   @if($mode === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="flex gap-2 md:ml-auto max-w-full overflow-x-auto" aria-label="Periode">
            @foreach(\App\Http\Controllers\TransactionDashboardController::PERIODS as $key => $label)
                <a href="{{ $url(['periode' => $key, 'page' => null]) }}"
                   class="h-11 px-5 rounded-full border text-[14px] font-semibold whitespace-nowrap flex items-center {{ $periodKey === $key ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}"
                   @if($periodKey === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    {{-- Judul --}}
    <div class="pt-10 pb-8">
        <div class="{{ $kicker }}">RINGKASAN</div>
        <h1 class="mt-2.5 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">{{ $penyedia ? 'Dashboard Penghasilan' : 'Dashboard Pengeluaran' }}</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">
            {{ $periodKey === 'tahun' ? 'Tahun ini' : ucfirst(strtolower($periodLabel)) . ' terakhir' }}, {{ $range }}. Hanya transaksi yang sudah dibayar.
        </p>
    </div>

    {{-- Kartu ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-[18px]">
        @foreach($stats as [$label, $icon, $value, $note])
            <div class="{{ $card }} flex flex-col gap-2.5">
                <div class="flex items-center gap-2.5">
                    <span class="text-[11px] font-bold tracking-[0.06em] text-on-surface-muted">{{ $label }}</span>
                    <span class="ml-auto w-[42px] h-[42px] rounded-full bg-tint text-primary grid place-items-center"><span class="msr" aria-hidden="true">{{ $icon }}</span></span>
                </div>
                <span class="text-[32px] leading-[1.1] tracking-[-0.02em] font-bold break-words">{{ $value }}</span>
                <span class="text-[13px] text-on-surface-muted">{{ $note }}</span>
            </div>
        @endforeach
    </div>

    {{-- Grafik --}}
    <section class="{{ $card }} mt-[18px] flex flex-col gap-5" aria-labelledby="chartTitle">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <div>
                <div class="{{ $kicker }}">GRAFIK</div>
                <h2 id="chartTitle" class="mt-1.5 text-[18px] leading-[1.3] font-semibold">{{ $penyedia ? 'Penghasilan' : 'Pengeluaran' }} per Periode</h2>
            </div>
            <div class="sm:ml-auto flex items-center gap-4 text-[13px] text-on-surface-muted">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-primary"></span>{{ $periodKey === 'tahun' ? 'Tahun ini' : strtolower($periodLabel) . ' ini' }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-secondary"></span>{{ ucfirst($compare) }}</span>
            </div>
        </div>

        @if($chart['empty'])
            <div class="h-[220px] rounded-[18px] bg-surface border border-dashed border-border grid place-items-center text-center px-6">
                <div class="flex flex-col items-center gap-2 text-on-surface-muted">
                    <span class="msr" style="font-size:28px" aria-hidden="true">bar_chart</span>
                    <span class="text-[14px]">Belum ada data untuk {{ $periodKey === 'tahun' ? 'tahun ini' : strtolower($periodLabel) . ' terakhir' }}</span>
                </div>
            </div>
        @else
            <div class="grid grid-cols-[56px_1fr] gap-3 overflow-x-auto pt-3" role="img"
                 aria-label="Grafik batang {{ $penyedia ? 'penghasilan' : 'pengeluaran' }}: {{ collect($chart['bars'])->map(fn ($b) => $b['label'] . ' ' . $rp($b['current']))->implode(', ') }}">
                <div class="relative h-[260px]" aria-hidden="true">
                    @foreach(range(4, 0) as $i)
                        <span class="absolute right-0 -translate-y-1/2 text-[12px] text-on-surface-muted whitespace-nowrap" style="top: {{ (4 - $i) * 25 }}%">{{ $rpShort($chart['step'] * $i) }}</span>
                    @endforeach
                </div>
                <div class="relative h-[260px] min-w-[280px]" aria-hidden="true">
                    @foreach(range(0, 4) as $i)
                        <div class="absolute inset-x-0 border-t border-border" style="top: {{ $i * 25 }}%"></div>
                    @endforeach
                    <div class="absolute inset-0 flex gap-1.5 sm:gap-3 px-2">
                        @foreach($chart['bars'] as $i => $b)
                            @php
                                $hc = round($b['current'] / $chart['max'] * 100, 1);
                                $hp = round($b['previous'] / $chart['max'] * 100, 1);
                            @endphp
                            <div class="group relative flex-1 h-full flex items-end justify-center gap-1">
                                <div class="absolute left-1/2 -translate-x-1/2 bg-white border border-border rounded-xl px-3 py-2 whitespace-nowrap z-10 shadow-card-hover {{ $i === $lastWithData ? '' : 'hidden group-hover:block' }}"
                                     style="bottom: calc({{ max($hc, $hp) }}% + 10px)">
                                    <div class="text-[12px] text-on-surface-muted">{{ $b['label'] }}</div>
                                    <div class="text-[14px] font-bold">{{ $rp($b['current']) }}</div>
                                </div>
                                <span class="w-full max-w-[28px] bg-primary rounded-t-lg" style="height: {{ $hc }}%"></span>
                                <span class="w-full max-w-[28px] bg-secondary rounded-t-lg" style="height: {{ $hp }}%"></span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <span></span>
                <div class="flex gap-1.5 sm:gap-3 px-2 min-w-[280px]" aria-hidden="true">
                    @foreach($chart['bars'] as $b)
                        <span class="flex-1 text-center text-[12px] text-on-surface-muted whitespace-nowrap">{{ $b['label'] }}</span>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- Riwayat transaksi --}}
    <div class="mt-14 mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="{{ $kicker }}">RIWAYAT</div>
            <h2 class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold">Riwayat Transaksi</h2>
        </div>
        @if($transactions->total())
            <a href="{{ route('transactions.export', ['mode' => $mode, 'periode' => $periodKey]) }}"
               class="h-10 px-[18px] rounded-full border border-border bg-white text-on-surface hover:border-secondary flex items-center gap-1.5 text-[14px] font-bold">
                <span class="msr" style="font-size:18px" aria-hidden="true">download</span>Unduh CSV
            </a>
        @endif
    </div>

    @if($transactions->isEmpty())
        <div class="min-h-[300px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px" aria-hidden="true">receipt_long</span></span>
            <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada transaksi</div>
            <p class="max-w-[320px] text-[14px] leading-normal text-on-surface-muted">
                Transaksi yang sudah dibayar {{ $periodKey === 'tahun' ? 'tahun ini' : 'dalam ' . strtolower($periodLabel) . ' terakhir' }} akan muncul di sini.
            </p>
            <a href="{{ $penyedia ? route('services.index') : route('home') }}"
               class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center text-[14px] font-bold">{{ $penyedia ? 'Lihat Jasa Saya' : 'Jelajahi Jasa' }}</a>
        </div>
    @else
        <div class="bg-white border border-border rounded-3xl shadow-card overflow-hidden">
            <table class="w-full text-left text-[14px]">
                <caption class="sr-only">Riwayat transaksi {{ $penyedia ? 'penghasilan' : 'pengeluaran' }}, {{ $range }}</caption>
                <thead class="hidden md:table-header-group bg-surface">
                    <tr class="text-[11px] font-bold tracking-[0.06em] uppercase text-on-surface-muted">
                        <th scope="col" class="h-11 px-6 font-bold">Tanggal</th>
                        <th scope="col" class="px-4 font-bold">Jasa</th>
                        <th scope="col" class="px-4 font-bold">{{ $penyedia ? 'Pencari' : 'Penyedia' }}</th>
                        <th scope="col" class="px-4 font-bold">Nominal</th>
                        <th scope="col" class="px-6 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $p)
                        @php
                            [$chip, $bg, $fg] = \App\Http\Controllers\TransactionDashboardController::statusChip($p);
                            $person = $penyedia ? $p->payer : $p->payee;
                        @endphp
                        <tr class="border-t border-border first:border-t-0 md:first:border-t hover:bg-surface grid grid-cols-[1fr_auto] gap-x-4 gap-y-1.5 px-6 py-4 md:table-row md:p-0">
                            <td class="text-[13px] text-on-surface-muted md:px-6 md:py-3.5 md:whitespace-nowrap">{{ $p->tx_at->translatedFormat('j M Y') }}</td>
                            <td class="col-span-2 md:col-span-1 font-semibold md:px-4 md:py-3.5 md:max-w-[280px] md:truncate order-first md:order-none">
                                @if($p->order)
                                    <a href="{{ route('orders.show', $p->order) }}" class="hover:text-primary">{{ $p->order->service?->judul ?? 'Jasa' }}</a>
                                @else
                                    Jasa
                                @endif
                            </td>
                            <td class="md:px-4 md:py-3.5">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <span aria-hidden="true" class="w-[30px] h-[30px] flex-none rounded-full bg-tint text-primary grid place-items-center text-[11px] font-bold">{{ $initials($person?->name) }}</span>
                                    <span class="truncate">{{ $person?->name ?? 'Pengguna' }}</span>
                                </span>
                            </td>
                            <td class="font-bold md:font-normal md:px-4 md:py-3.5 md:whitespace-nowrap">{{ $rp($p->amount) }}</td>
                            <td class="col-span-2 md:col-span-1 md:px-6 md:py-3.5">
                                <span class="inline-flex items-center gap-[7px] h-7 px-3 rounded-full text-[13px] font-semibold whitespace-nowrap" style="background: {{ $bg }}; color: {{ $fg }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>{{ $chip }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <nav class="flex flex-wrap justify-between items-center gap-3 mt-6 text-[13px] text-on-surface-muted" aria-label="Halaman">
                <span>Menampilkan {{ $transactions->count() }} dari {{ $transactions->total() }} transaksi</span>
                <div class="flex gap-1.5">
                    @if($transactions->onFirstPage())
                        <span class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center opacity-40" aria-hidden="true"><span class="msr">chevron_left</span></span>
                    @else
                        <a href="{{ $transactions->previousPageUrl() }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary" aria-label="Halaman sebelumnya"><span class="msr" aria-hidden="true">chevron_left</span></a>
                    @endif
                    @foreach(range(1, $transactions->lastPage()) as $pg)
                        @if($pg === $transactions->currentPage())
                            <span class="w-11 h-11 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $pg }}</span>
                        @else
                            <a href="{{ $transactions->url($pg) }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary">{{ $pg }}</a>
                        @endif
                    @endforeach
                    @if($transactions->hasMorePages())
                        <a href="{{ $transactions->nextPageUrl() }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary" aria-label="Halaman berikutnya"><span class="msr" aria-hidden="true">chevron_right</span></a>
                    @else
                        <span class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center opacity-40" aria-hidden="true"><span class="msr">chevron_right</span></span>
                    @endif
                </div>
            </nav>
        @endif
    @endif
</div>
@endsection
