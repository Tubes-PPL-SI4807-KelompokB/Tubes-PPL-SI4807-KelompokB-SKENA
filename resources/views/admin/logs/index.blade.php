@extends('layouts.admin')
@section('page-title', 'Log Admin')

{{--
    PBI-03 Manajemen Log Admin (FR-09): daftar jejak aksi admin yang tercatat otomatis.
    Hanya-baca: bisa dicari dan disaring per modul, admin, dan rentang tanggal (WIB).
--}}

@php
    $th  = 'px-4 first:pl-6 last:pr-6 text-left text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-on-surface-muted';
    $sel = 'h-11 w-full px-4 rounded-full border border-border bg-white text-[14px] text-on-surface outline-none focus:border-primary';
@endphp

@section('page-head')
    <div class="pt-10 pb-8">
        <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">LOG AUDIT SISTEM</div>
        <h1 class="mt-2.5 m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">Log Admin</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">Setiap aksi admin tercatat otomatis di sini dan tidak bisa diubah atau dihapus.</p>
    </div>
@endsection

@section('content')
    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach([
            ['today', 'Aksi Hari Ini', 'today'],
            ['week', '7 Hari Terakhir', 'date_range'],
            ['admins', 'Admin Aktif (30 Hari)', 'shield_person'],
        ] as [$key, $label, $icon])
            <div class="bg-white border border-border rounded-3xl shadow-card p-5 flex items-center gap-4">
                <span class="w-11 h-11 flex-none rounded-full bg-tint-strong text-primary grid place-items-center" aria-hidden="true"><span class="msr" style="font-size:21px">{{ $icon }}</span></span>
                <div>
                    <div class="text-[11px] font-bold tracking-[0.06em] uppercase text-on-surface-muted">{{ $label }}</div>
                    <div class="mt-1 text-[26px] leading-none font-bold">{{ number_format($summary[$key], 0, ',', '.') }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.logs.index') }}" role="search" class="mt-6 bg-white border border-border rounded-3xl shadow-card p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-[2fr_1.2fr_1.2fr_1fr_1fr_auto] gap-3 items-end">
            <div class="fld">
                <label for="logQ">Cari</label>
                <input id="logQ" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="inp" placeholder="Deskripsi atau kode aksi…">
            </div>
            <div class="fld">
                <label for="logModul">Modul</label>
                <select id="logModul" name="modul" class="{{ $sel }}">
                    <option value="">Semua modul</option>
                    @foreach($modules as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['modul'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld">
                <label for="logAdmin">Admin</label>
                <select id="logAdmin" name="admin" class="{{ $sel }}">
                    <option value="">Semua admin</option>
                    @foreach($admins as $a)
                        <option value="{{ $a->id }}" @selected((int) ($filters['admin'] ?? 0) === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld">
                <label for="logDari">Dari</label>
                <input id="logDari" type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="{{ $sel }}"
                       aria-invalid="{{ $dateError ? 'true' : 'false' }}">
            </div>
            <div class="fld">
                <label for="logSampai">Sampai</label>
                <input id="logSampai" type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="{{ $sel }}"
                       aria-invalid="{{ $dateError ? 'true' : 'false' }}" aria-describedby="logDateErr">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="h-11 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-semibold flex items-center gap-1.5"><span class="msr" style="font-size:18px">filter_list</span>Terapkan</button>
                @if($filtered)
                    <a href="{{ route('admin.logs.index') }}" class="h-11 px-4 rounded-full border border-border bg-white text-[14px] font-semibold flex items-center">Reset</a>
                @endif
            </div>
        </div>
        @if($dateError)
            <p class="err mt-3" id="logDateErr" role="alert"><span class="msr">error</span><span>{{ $dateError }}</span></p>
        @endif
    </form>

    {{-- Daftar --}}
    @if($total === 0)
        <div class="mt-6 min-h-[360px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px">history</span></span>
            <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada aksi admin</div>
            <p class="max-w-[340px] text-[14px] leading-normal text-on-surface-muted">Aksi seperti menambah kategori, memverifikasi mahasiswa, atau memoderasi konten akan tercatat di sini secara otomatis.</p>
        </div>
    @else
        <div class="mt-6 bg-white border border-border rounded-3xl shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse" style="min-width:880px;table-layout:fixed">
                    <colgroup><col style="width:17%"><col style="width:16%"><col style="width:22%"><col style="width:31%"><col style="width:14%"></colgroup>
                    <thead>
                        <tr class="h-11 bg-surface border-b border-border">
                            <th scope="col" class="{{ $th }}">WAKTU (WIB)</th>
                            <th scope="col" class="{{ $th }}">ADMIN</th>
                            <th scope="col" class="{{ $th }}">AKSI</th>
                            <th scope="col" class="{{ $th }}">DESKRIPSI</th>
                            <th scope="col" class="{{ $th }}" style="text-align:right">DETAIL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $i => $log)
                            <tr class="hover:bg-surface {{ $i ? 'border-t border-border' : '' }}">
                                <td class="px-4 pl-6 py-4 text-[14px]">
                                    <div class="font-semibold">{{ $log->local_time?->translatedFormat('d M Y') }}</div>
                                    <div class="text-[13px] text-on-surface-muted">{{ $log->local_time?->format('H.i') }} · {{ $log->created_at?->locale('id')->diffForHumans() }}</div>
                                </td>
                                <td class="px-4 py-4 text-[14px] font-semibold truncate">{{ $log->admin?->name ?? 'Admin terhapus' }}</td>
                                <td class="px-4 py-4">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-9 h-9 flex-none rounded-full bg-tint text-primary grid place-items-center" aria-hidden="true"><span class="msr" style="font-size:18px">{{ $log->icon }}</span></span>
                                        <span class="min-w-0">
                                            <span class="block text-[14px] font-semibold truncate">{{ $log->title }}</span>
                                            <span class="block text-[12px] text-on-surface-muted truncate">{{ $log->module_label }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-[14px] leading-[1.45] text-on-surface-variant break-words">{{ $log->description ?: '—' }}</td>
                                <td class="px-4 pr-6 py-4 text-right">
                                    <a href="{{ route('admin.logs.show', $log) }}" class="h-9 px-4 rounded-full bg-surface hover:bg-tint text-[13px] font-semibold inline-flex items-center" aria-label="Lihat detail {{ $log->title }}">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-10 py-12 text-center text-[14px] leading-normal text-on-surface-muted">
                                Tidak ada aksi yang cocok dengan filter ini. <a href="{{ route('admin.logs.index') }}" class="font-semibold text-primary">Tampilkan semua log</a>.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap justify-between items-center gap-3 px-6 py-3.5 border-t border-border text-[13px] text-on-surface-muted">
                <span>Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ number_format($logs->total(), 0, ',', '.') }} entri</span>
                @if($logs->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Halaman">
                        @php
                            $cur = $logs->currentPage(); $last = $logs->lastPage();
                            $pages = collect([1, $cur - 1, $cur, $cur + 1, $last])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
                        @endphp
                        @if($logs->onFirstPage())
                            <span class="w-11 h-11 rounded-full border border-border grid place-items-center opacity-40" aria-hidden="true"><span class="msr">chevron_left</span></span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="w-11 h-11 rounded-full border border-border grid place-items-center hover:border-secondary" aria-label="Halaman sebelumnya"><span class="msr">chevron_left</span></a>
                        @endif
                        @foreach($pages as $idx => $p)
                            @if($idx && $p - $pages[$idx - 1] > 1)<span class="px-1" aria-hidden="true">…</span>@endif
                            @if($p === $cur)
                                <span class="w-11 h-11 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $p }}</span>
                            @else
                                <a href="{{ $logs->url($p) }}" class="w-11 h-11 rounded-full border border-border grid place-items-center hover:border-secondary">{{ $p }}</a>
                            @endif
                        @endforeach
                        @if($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="w-11 h-11 rounded-full border border-border grid place-items-center hover:border-secondary" aria-label="Halaman berikutnya"><span class="msr">chevron_right</span></a>
                        @else
                            <span class="w-11 h-11 rounded-full border border-border grid place-items-center opacity-40" aria-hidden="true"><span class="msr">chevron_right</span></span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    @endif
@endsection
