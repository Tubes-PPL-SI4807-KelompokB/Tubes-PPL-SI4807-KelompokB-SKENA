@extends('layouts.admin')

@section('page-title', 'Laporan Pengguna')

{{-- PBI-18 Manajemen Laporan (FR-24), sisi admin: antrean laporan pengguna yang perlu ditinjau. --}}
@php
    use App\Models\ModerasiKonten;
    use App\Models\Report;

    $th = 'px-4 first:pl-6 last:pr-6 text-left text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-on-surface-muted';

    $tab = fn ($key) => route('admin.reports.index', array_filter([
        'status' => $key,
        'jenis' => $type,
        'q' => $search
    ]));
@endphp

@section('page-head')
    <div class="pt-8 pb-6 flex flex-col md:flex-row md:items-end gap-4">
        <div class="flex-1">
            <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">
                PBI-18 · LAPORAN &amp; PENGADUAN
            </div>

            <h1 class="mt-2.5 m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">
                Laporan Pengguna
            </h1>

            <p class="mt-2 text-[15px] text-on-surface-muted">
                Tinjau laporan, tindak kontennya lewat Moderasi Konten, lalu tandai selesai.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" role="search"
              class="h-11 w-full md:w-80 px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">

            <span class="msr text-on-surface-muted" aria-hidden="true">search</span>

            <label for="repSearch" class="sr-only">Cari laporan</label>

            <input
                id="repSearch"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari alasan atau penjelasan…"
                class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px]"
            >

            @if($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            @if($type)
                <input type="hidden" name="jenis" value="{{ $type }}">
            @endif
        </form>
    </div>
@endsection

@section('content')
<div class="flex flex-col md:flex-row md:items-center gap-3 mb-5">

    {{-- Filter status laporan --}}
    <nav class="flex flex-wrap gap-2" aria-label="Saring status">
        @foreach([null => 'Semua'] + Report::STATUS_LABELS as $key => $label)
            @php
                $on = $status === ($key ?: null);
                $n = $key
                    ? (int) ($counts[$key] ?? 0)
                    : (int) $counts->sum();
            @endphp

            <a
                href="{{ $tab($key) }}"
                @if($on) aria-current="page" @endif
                class="h-10 px-4 rounded-full text-[14px] font-semibold inline-flex items-center gap-2 {{ $on ? 'bg-primary text-white' : 'bg-white border border-border text-on-surface hover:border-secondary' }}"
            >
                {{ $label }}

                <span class="text-[12px] {{ $on ? 'text-white/80' : 'text-on-surface-muted' }}">
                    {{ $n }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Filter jenis konten --}}
    <form method="GET" action="{{ route('admin.reports.index') }}" class="md:ml-auto flex items-center gap-2">

        @if($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif

        @if($search !== '')
            <input type="hidden" name="q" value="{{ $search }}">
        @endif

        <label for="repType" class="sr-only">Jenis konten</label>

        <select
            id="repType"
            name="jenis"
            onchange="this.form.requestSubmit()"
            class="inp"
            style="height:40px;width:auto"
        >
            <option value="">Semua jenis</option>

            @foreach(ModerasiKonten::TYPES as $key => [$label])
                <option value="{{ $key }}" @selected($type === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        <noscript>
            <button type="submit" class="h-10 px-4 rounded-full border border-border bg-white text-[14px] font-semibold">
                Saring
            </button>
        </noscript>
    </form>
</div>

{{-- Kondisi ketika laporan kosong --}}
@if($reports->isEmpty())

    <div class="min-h-[280px] bg-white border border-border rounded-3xl flex flex-col items-center justify-center text-center gap-2.5 p-8">

        <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center">
            <span class="msr" style="font-size:30px" aria-hidden="true">flag</span>
        </span>

        @if($status || $type || $search !== '')

            <div class="mt-2 text-[18px] font-semibold">
                Tidak ada laporan yang cocok
            </div>

            <a href="{{ route('admin.reports.index') }}" class="text-[14px] font-semibold text-primary">
                Tampilkan semua laporan
            </a>

        @else

            <div class="mt-2 text-[18px] font-semibold">
                Belum ada laporan dari pengguna
            </div>

            <p class="max-w-[320px] text-[14px] text-on-surface-muted">
                Laporan yang dikirim mahasiswa akan muncul di sini.
            </p>

        @endif
    </div>

@else

    {{-- Tabel daftar laporan --}}
    <div class="bg-white border border-border rounded-3xl shadow-card overflow-hidden">

        <div class="overflow-x-auto">

            <table class="w-full border-collapse" style="min-width:860px;table-layout:fixed">

                <colgroup>
                    <col style="width:14%">
                    <col style="width:20%">
                    <col style="width:32%">
                    <col style="width:20%">
                    <col style="width:14%">
                </colgroup>

                <thead>
                    <tr class="h-11 bg-surface border-b border-border">

                        <th scope="col" class="{{ $th }}">
                            KODE
                        </th>

                        <th scope="col" class="{{ $th }}">
                            KONTEN
                        </th>

                        <th scope="col" class="{{ $th }}">
                            ALASAN
                        </th>

                        <th scope="col" class="{{ $th }}">
                            PELAPOR
                        </th>

                        <th scope="col" class="{{ $th }}">
                            STATUS
                        </th>

                    </tr>
                </thead>

                <tbody>
                    @foreach($reports as $i => $r)

                        <tr class="hover:bg-surface {{ $i ? 'border-t border-border' : '' }}">

                            {{-- Kode laporan --}}
                            <td class="px-4 pl-6 py-4">
                                <a
                                    href="{{ route('admin.reports.show', $r) }}"
                                    class="text-[14px] font-bold text-primary hover:text-primary-hover"
                                    aria-label="Tinjau laporan {{ $r->code }}"
                                >
                                    {{ $r->code }}
                                </a>
                            </td>

                            {{-- Konten yang dilaporkan --}}
                            <td class="px-4 py-4">
                                <span class="inline-flex h-6 px-2.5 rounded-full bg-tint text-primary text-[12px] font-semibold items-center">
                                    {{ $r->type_label }} #{{ $r->content_id }}
                                </span>
                            </td>

                            {{-- Alasan dan deskripsi --}}
                            <td class="px-4 py-4 text-[14px]">

                                <div class="font-semibold truncate">
                                    {{ $r->reason }}
                                </div>

                                <div class="text-[13px] text-on-surface-muted line-clamp-1 break-words">
                                    {{ $r->description }}
                                </div>

                            </td>

                            {{-- Informasi pelapor --}}
                            <td class="px-4 py-4 text-[14px]">

                                <div class="font-semibold truncate">
                                    {{ $r->reporter?->name ?? 'Pengguna terhapus' }}
                                </div>

                                <div class="text-[12px] text-on-surface-muted">
                                    {{ $r->created_at?->locale('id')->diffForHumans() }}
                                </div>

                            </td>

                            {{-- Status laporan --}}
                            <td class="px-4 pr-6 py-4">

                                <span class="h-7 px-3 rounded-full text-[12px] font-bold inline-flex items-center gap-1.5 {{ $r->status_tone }}">

                                    <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>

                                    {{ $r->status_label }}

                                </span>

                            </td>

                        </tr>

                    @endforeach
                </tbody>

            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $reports->links() }}
    </div>

@endif
@endsection