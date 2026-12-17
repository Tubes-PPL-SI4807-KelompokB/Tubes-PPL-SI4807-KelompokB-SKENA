@extends('layouts.admin')
@section('page-title', 'Moderasi Konten')

{{--
    PBI-03 Manajemen Log Admin (FR-09) — Moderasi Konten:
    daftar keputusan admin atas jasa, portofolio, dan ulasan (tampil / disembunyikan / dihapus),
    slide-over tambah/ubah, dan konfirmasi hapus yang menyebut nama konten.
--}}

@use('App\Models\ModerasiKonten')

@php
    $bag     = $errors->getBag('moderasi');
    $editing = request('ubah') ? ModerasiKonten::find((int) request('ubah')) : null;
    $editing = $editing?->isLatest() ? $editing : null;
    $toForm  = fn ($m) => [
        'id' => $m->id, 'type' => $m->content_type, 'content' => $m->content_id, 'status' => $m->status,
        'reason' => $m->reason, 'report' => $m->report_id, 'label' => "{$m->type_label} #{$m->content_id}",
        'update' => route('admin.moderasi.update', $m),
    ];
    $reopen = $bag->any() ? [
        'id' => old('_moderasi_id'), 'type' => old('content_type'), 'content' => old('content_id'), 'status' => old('status'),
        'reason' => old('reason'), 'report' => old('report_id'), 'label' => old('_label'),
        'update' => old('_moderasi_id') ? route('admin.moderasi.update', old('_moderasi_id')) : null,
    ] : ($editing ? $toForm($editing) : (request('tambah') ? [
        'type' => request('jenis'), 'content' => request('konten'), 'report' => request('laporan'),
    ] : null));

    $th    = 'px-4 first:pl-6 last:pr-6 text-left text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-on-surface-muted';
    $ibtn  = 'w-9 h-9 rounded-full border border-border bg-white grid place-items-center';
    $tones = [
        'tampil'        => 'bg-success-container text-on-success-container',
        'disembunyikan' => 'bg-warning-container text-on-warning-container',
        'dihapus'       => 'bg-error-container text-on-error-container',
    ];
    $tab = fn ($key) => route('admin.moderasi.index', array_filter(['status' => $key, 'jenis' => $type, 'q' => $search]));
@endphp

@section('page-head')
    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('admin.moderasi.index') }}" role="search"
              class="h-11 w-full md:w-80 px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">
            <span class="msr text-on-surface-muted">search</span>
            <label for="modSearch" class="sr-only">Cari alasan moderasi</label>
            <input id="modSearch" type="search" name="q" value="{{ $search }}" placeholder="Cari alasan…"
                   class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px] text-on-surface placeholder:text-on-surface-muted">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            @if($type)<input type="hidden" name="jenis" value="{{ $type }}">@endif
        </form>
        <button type="button" x-data @click="$dispatch('moderasi-form', {})"
                class="h-11 px-[22px] w-full md:w-auto md:ml-auto justify-center rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-semibold whitespace-nowrap">
            <span class="msr">add</span>Tambah Moderasi
        </button>
    </div>
    <div class="pt-10 pb-8">
        <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary">ADMINISTRASI</div>
        <h1 class="mt-2.5 m-0 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">Moderasi Konten</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">Catat keputusan atas jasa, portofolio, atau ulasan yang dilaporkan. Setiap keputusan tercatat di Log Admin.</p>
    </div>
@endsection

@section('content')
<div x-data="moderasiAdmin(@js($reopen))" @moderasi-form.window="open($event.detail)" @keydown.escape.window="closeAll()">

    {{-- Tab status + filter jenis --}}
    <div class="flex flex-wrap items-center gap-2 mb-5">
        <nav class="flex flex-wrap gap-2" aria-label="Saring status">
            @foreach([null => 'Semua'] + ModerasiKonten::STATUS_LABELS as $key => $label)
                @php $on = $status === ($key ?: null); $n = $key ? ($counts[$key] ?? 0) : $total; @endphp
                <a href="{{ $tab($key ?: null) }}" @if($on) aria-current="page" @endif
                   class="h-10 px-4 rounded-full border text-[14px] font-semibold flex items-center gap-2 {{ $on ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface-variant hover:border-secondary' }}">
                    {{ $label }} <span class="text-[12px] {{ $on ? 'text-white/80' : 'text-on-surface-muted' }}">{{ $n }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.moderasi.index') }}" class="md:ml-auto flex items-center gap-2">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            <label for="modType" class="text-[13px] font-semibold text-on-surface-muted">Jenis</label>
            <select id="modType" name="jenis" onchange="this.form.requestSubmit()"
                    class="h-10 px-4 rounded-full border border-border bg-white text-[14px] outline-none focus:border-primary">
                <option value="">Semua jenis</option>
                @foreach(ModerasiKonten::TYPES as $key => [$label])
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="h-10 px-4 rounded-full border border-border bg-white text-[14px] font-semibold">Saring</button></noscript>
        </form>
    </div>

    @if($total === 0)
        <div class="min-h-[400px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px">shield_person</span></span>
            <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada keputusan moderasi</div>
            <p class="max-w-[340px] text-[14px] leading-normal text-on-surface-muted">Saat ada jasa, portofolio, atau ulasan yang melanggar aturan, catat keputusanmu di sini.</p>
            <button type="button" @click="open({})" class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-semibold"><span class="msr">add</span>Tambah Moderasi</button>
        </div>
    @else
        <div class="bg-white border border-border rounded-3xl shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse" style="min-width:900px;table-layout:fixed">
                    <colgroup><col style="width:30%"><col style="width:26%"><col style="width:13%"><col style="width:17%"><col style="width:14%"></colgroup>
                    <thead>
                        <tr class="h-11 bg-surface border-b border-border">
                            <th scope="col" class="{{ $th }}">KONTEN</th>
                            <th scope="col" class="{{ $th }}">ALASAN</th>
                            <th scope="col" class="{{ $th }}">STATUS</th>
                            <th scope="col" class="{{ $th }}">MODERATOR</th>
                            <th scope="col" class="{{ $th }}" style="text-align:right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $m)
                            @php $name = "{$m->type_label} #{$m->content_id}"; @endphp
                            <tr class="hover:bg-surface {{ $i ? 'border-t border-border' : '' }}">
                                <td class="px-4 pl-6 py-4">
                                    <a href="{{ route('admin.moderasi.show', $m) }}" class="block min-w-0 group">
                                        <span class="inline-flex h-6 px-2.5 rounded-full bg-tint text-primary text-[12px] font-semibold items-center">{{ $name }}</span>
                                        <span class="mt-1.5 block text-[14px] leading-[1.4] font-semibold truncate group-hover:text-primary">{{ $m->content_summary ?? 'Konten sudah tidak tersedia' }}</span>
                                    </a>
                                </td>
                                <td class="px-4 py-4 text-[14px] leading-[1.45] text-on-surface-variant"><span class="line-clamp-2 break-words">{{ $m->reason ?: '—' }}</span></td>
                                <td class="px-4 py-4">
                                    <span class="h-7 px-3 rounded-full text-[12px] font-bold inline-flex items-center gap-1.5 {{ $tones[$m->status] ?? 'bg-surface text-on-surface-muted' }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $m->status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-[14px]">
                                    <div class="font-semibold truncate">{{ $m->moderator?->name ?? '—' }}</div>
                                    <div class="text-[12px] text-on-surface-muted">{{ ($m->moderated_at ?? $m->created_at)?->locale('id')->diffForHumans() }}</div>
                                </td>
                                <td class="px-4 pr-6 py-4">
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route('admin.moderasi.show', $m) }}" class="{{ $ibtn }} text-on-surface hover:border-secondary" aria-label="Lihat detail {{ $name }}"><span class="msr" style="font-size:18px">visibility</span></a>
                                        @if($latestIds->has($m->id))
                                            <button type="button" class="{{ $ibtn }} text-on-surface hover:border-secondary" aria-label="Ubah moderasi {{ $name }}" @click="open(@js($toForm($m)))"><span class="msr" style="font-size:18px">edit</span></button>
                                        @endif
                                        <button type="button" class="{{ $ibtn }} text-[#B91C1C] hover:bg-error-container" aria-label="Hapus catatan moderasi {{ $name }}"
                                                @click="del = @js(['name' => $name, 'url' => route('admin.moderasi.destroy', $m)])"><span class="msr" style="font-size:18px">delete</span></button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-10 py-12 text-center text-[14px] leading-normal text-on-surface-muted">
                                Tidak ada keputusan yang cocok dengan filter ini. <a href="{{ route('admin.moderasi.index') }}" class="font-semibold text-primary">Tampilkan semua</a>.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="flex flex-wrap justify-between items-center gap-3 px-6 py-3.5 border-t border-border text-[13px] text-on-surface-muted">
                    <span>Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} keputusan</span>
                    <nav class="flex gap-1.5" aria-label="Halaman">
                        @if(! $items->onFirstPage())<a href="{{ $items->previousPageUrl() }}" class="h-11 px-4 rounded-full border border-border grid place-items-center hover:border-secondary">Sebelumnya</a>@endif
                        <span class="h-11 px-4 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
                        @if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" class="h-11 px-4 rounded-full border border-border grid place-items-center hover:border-secondary">Berikutnya</a>@endif
                    </nav>
                </div>
            @endif
        </div>
    @endif

    {{-- Slide-over tambah/ubah --}}
    <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-50" style="background:rgba(15,23,42,0.32)" @click="closeAll()"></div>
    <aside x-show="drawer" x-cloak x-trap.noscroll.inert="drawer" role="dialog" aria-modal="true" aria-labelledby="modFormTitle"
           class="fixed top-0 right-0 bottom-0 z-[51] w-full max-w-[480px] bg-white sm:rounded-l-3xl overflow-y-auto" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)"
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <form method="POST" :action="form.update || @js(route('admin.moderasi.store'))" action="{{ route('admin.moderasi.store') }}"
              class="min-h-full flex flex-col gap-5 px-6 py-8 sm:px-10 sm:py-9">
            @csrf
            <input type="hidden" name="_method" :value="form.id ? 'PUT' : 'POST'" value="POST">
            <input type="hidden" name="_moderasi_id" :value="form.id">
            <input type="hidden" name="_label" :value="form.label">

            <div class="flex justify-between items-start gap-4">
                <div>
                    <div class="text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary" x-text="form.id ? 'UBAH MODERASI' : 'TAMBAH MODERASI'">TAMBAH MODERASI</div>
                    <h2 id="modFormTitle" class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold" x-text="form.id ? form.label : 'Keputusan Baru'">Keputusan Baru</h2>
                </div>
                <button type="button" class="circ" aria-label="Tutup" @click="closeAll()"><span class="msr">close</span></button>
            </div>

            <template x-if="!form.id">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="fld">
                        <label for="m_type">Jenis Konten</label>
                        <select id="m_type" name="content_type" x-model="form.type" x-ref="first" required
                                aria-describedby="m_type_err" aria-invalid="{{ $bag->has('content_type') ? 'true' : 'false' }}"
                                class="h-12 w-full px-5 rounded-full border border-border bg-white text-[15px] outline-none focus:border-primary">
                            <option value="">Pilih jenis</option>
                            @foreach(ModerasiKonten::TYPES as $key => [$label])
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="err" id="m_type_err" @unless($bag->has('content_type')) hidden @endunless><span class="msr">error</span><span>{{ $bag->first('content_type') }}</span></p>
                    </div>
                    <div class="fld">
                        <label for="m_id">ID Konten</label>
                        <input id="m_id" name="content_id" type="number" min="1" inputmode="numeric" class="inp" x-model="form.content" required placeholder="Contoh: 12"
                               aria-describedby="m_id_err m_id_hint" aria-invalid="{{ $bag->has('content_id') ? 'true' : 'false' }}">
                        <p class="text-[12px] text-on-surface-muted" id="m_id_hint">Lihat ID di laporan atau di alamat halaman konten.</p>
                        <p class="err" id="m_id_err" @unless($bag->has('content_id')) hidden @endunless><span class="msr">error</span><span>{{ $bag->first('content_id') }}</span></p>
                    </div>
                </div>
            </template>

            <fieldset class="fld">
                <legend class="mb-1.5">Keputusan</legend>
                <div class="grid grid-cols-3 gap-2" role="radiogroup">
                    @foreach(ModerasiKonten::STATUS_LABELS as $key => $label)
                        <label class="h-12 rounded-full border text-[14px] font-semibold grid place-items-center cursor-pointer transition-colors"
                               :class="form.status === @js($key) ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface hover:border-secondary'">
                            <input type="radio" name="status" value="{{ $key }}" x-model="form.status" class="sr-only" required>{{ $label }}
                        </label>
                    @endforeach
                </div>
                <p class="err" @unless($bag->has('status')) hidden @endunless><span class="msr">error</span><span>{{ $bag->first('status') }}</span></p>
            </fieldset>

            <div class="fld">
                <label for="m_reason">Alasan <span class="opt" x-show="form.status === 'tampil'">(opsional)</span></label>
                <textarea id="m_reason" name="reason" rows="4" maxlength="500" x-model="form.reason"
                          :required="form.status && form.status !== 'tampil'"
                          placeholder="Contoh: Deskripsi jasa memuat kontak di luar platform."
                          aria-describedby="m_reason_err" aria-invalid="{{ $bag->has('reason') ? 'true' : 'false' }}"
                          class="px-5 py-3.5 rounded-[20px] border border-border bg-white text-[15px] leading-normal text-on-surface outline-none resize-none focus:border-primary focus:ring-[3px] focus:ring-tint-strong"></textarea>
                <p class="err" id="m_reason_err" @unless($bag->has('reason')) hidden @endunless><span class="msr">error</span><span>{{ $bag->first('reason') }}</span></p>
            </div>

            <div class="fld">
                <label for="m_report">Laporan Terkait <span class="opt">(opsional)</span></label>
                <select id="m_report" name="report_id" x-model="form.report"
                        class="h-12 w-full px-5 rounded-full border border-border bg-white text-[15px] outline-none focus:border-primary"
                        aria-describedby="m_report_err">
                    <option value="">Tanpa laporan</option>
                    @foreach($reports as $r)
                        <option value="{{ $r['id'] }}">{{ $r['label'] }}</option>
                    @endforeach
                </select>
                @if($reports->isEmpty())<p class="text-[12px] text-on-surface-muted">Belum ada laporan dari pengguna.</p>@endif
                <p class="err" id="m_report_err" @unless($bag->has('report_id')) hidden @endunless><span class="msr">error</span><span>{{ $bag->first('report_id') }}</span></p>
            </div>

            <div class="mt-auto grid grid-cols-2 gap-2.5">
                <button type="button" class="h-12 rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="closeAll()">Batal</button>
                <button type="submit" class="h-12 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">Simpan Keputusan</button>
            </div>
        </form>
    </aside>

    {{-- Konfirmasi hapus catatan --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="closeAll()">
        <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delModTitle" aria-describedby="delModDesc"
             class="w-full max-w-[420px] bg-white rounded-3xl p-7 flex flex-col gap-2.5" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)">
            <span class="w-[52px] h-[52px] rounded-full bg-error-container text-[#B91C1C] grid place-items-center"><span class="msr" style="font-size:26px">delete</span></span>
            <h3 id="delModTitle" class="mt-2.5 text-[20px] leading-[1.3] font-bold">Hapus catatan moderasi "<span x-text="del?.name"></span>"?</h3>
            <p id="delModDesc" class="text-[14px] leading-normal text-on-surface-muted">Catatan keputusan ini akan hilang dari daftar. Kontennya sendiri tidak ikut terhapus, dan riwayat penghapusan tetap tercatat di Log Admin.</p>
            <form method="POST" :action="del?.url" class="grid grid-cols-2 gap-2.5 mt-3.5">
                @csrf @method('DELETE')
                <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="closeAll()">Batal</button>
                <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menghapus…">Hapus Catatan</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('moderasiAdmin', (reopen) => ({
            drawer: false,
            del: null,
            form: {},
            init() { if (reopen) this.open(reopen); },
            open(m) {
                m = m || {};
                this.form = {
                    id: m.id || '', type: m.type || '', content: m.content || '', status: m.status || '',
                    reason: m.reason || '', report: m.report ? String(m.report) : '', label: m.label || '', update: m.update || null,
                };
                this.drawer = true;
                this.$nextTick(() => setTimeout(() => {
                    const first = this.$refs.first || this.$root.querySelector('input[name=status]');
                    first && first.focus();
                }, 60));
            },
            closeAll() { this.drawer = false; this.del = null; },
        }));
    });
</script>
@endpush
