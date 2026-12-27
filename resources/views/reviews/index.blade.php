@extends('layouts.app')
@section('title', ($tab === 'saya' ? 'Ulasan Saya' : 'Ulasan Diterima') . ' — SKENA')

{{--
    PBI-16 Manajemen Review dan Rating — sesuai Claude Design "PBI-16 Ulasan":
    p16-1 Ulasan Saya (menunggu ulasan + ulasan yang ditulis), p16-2 modal beri/ubah ulasan,
    p16-3 Ulasan Diterima (rata-rata + sebaran bintang) dan modal konfirmasi hapus.
    Toast sukses/galat dari layout (session 'success' / 'error').
--}}

@php
    $kicker = 'text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary';
    $ibtn   = 'w-9 h-9 rounded-full border border-border bg-white grid place-items-center';
    $card   = 'bg-white border border-border rounded-3xl p-6 shadow-card min-w-0';
    $rp     = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $initials = fn (?string $name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    $starPath = 'M12 2.6l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.4l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z';
    $starRow = function (float $value, int $size = 16) use ($starPath) {
        $html = '';
        foreach (range(1, 5) as $i) {
            $fill = max(0, min(1, $value - ($i - 1)));
            $id = 'st' . uniqid();
            $html .= '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" class="flex-none">'
                . ($fill > 0 && $fill < 1 ? '<defs><clipPath id="'.$id.'"><rect x="0" y="0" width="'.(24 * $fill).'" height="24"/></clipPath></defs>' : '')
                . '<path d="'.$starPath.'" fill="'.($fill >= 1 ? '#3F749C' : '#E0ECF6').'"/>'
                . ($fill > 0 && $fill < 1 ? '<path d="'.$starPath.'" fill="#3F749C" clip-path="url(#'.$id.')"/>' : '')
                . '</svg>';
        }
        return $html;
    };
    $filterUrl = fn ($s) => route('reviews.index', array_filter(['tab' => $tab === 'saya' ? null : $tab, 'bintang' => $s]));

    // Data modal beri/ubah ulasan
    $modalRows = collect();
    if ($tab === 'saya') {
        foreach ($pendingOrders as $o) {
            $modalRows['o' . $o->id] = [
                'id' => null, 'order_id' => $o->id, 'title' => $o->service?->judul ?? 'Jasa',
                'meta' => collect([$o->service?->provider?->name, $o->code, $rp($o->harga_final)])->filter()->implode(' · '),
                'rating' => 0, 'comment' => '',
            ];
        }
        foreach ($reviews as $r) {
            $modalRows['r' . $r->id] = [
                'id' => $r->id, 'order_id' => $r->order_id, 'title' => $r->order?->service?->judul ?? 'Jasa',
                'meta' => collect([$r->reviewedUser?->name, $r->order?->code])->filter()->implode(' · '),
                'rating' => $r->rating, 'comment' => (string) $r->comment,
                'update' => route('reviews.update', $r), 'destroy' => route('reviews.destroy', $r),
            ];
        }
    }

    $reviewErrors = $errors->getBag('review');
    $reopen = null;
    if ($reviewErrors->any()) {
        $base = $modalRows[old('_review_id') ? 'r' . old('_review_id') : 'o' . old('order_id')] ?? null;
        if ($base) {
            $reopen = array_merge($base, ['rating' => (int) old('rating'), 'comment' => (string) old('comment')]);
        }
    }
@endphp

@section('content')
<div x-data="reviewPage(@js($reopen), @js(\App\Models\Review::RATING_LABELS))" @keydown.escape.window="close()">

    {{-- Toolbar: tab + filter bintang --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <nav class="inline-flex gap-0.5 p-[3px] h-11 items-center rounded-full bg-white border border-border" aria-label="Jenis ulasan">
            @foreach(\App\Http\Controllers\ReviewController::TABS as $key => $label)
                <a href="{{ route('reviews.index', $key === 'saya' ? [] : ['tab' => $key]) }}"
                   class="h-9 px-[18px] rounded-full flex items-center text-[14px] font-semibold whitespace-nowrap {{ $tab === $key ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-on-surface' }}"
                   @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="flex gap-2 md:ml-auto max-w-full overflow-x-auto" aria-label="Filter rating">
            @foreach([null, 5, 4, 3, 2, 1] as $s)
                @php($on = $stars === $s)
                <a href="{{ $filterUrl($s) }}"
                   class="h-11 px-4 rounded-full border text-[14px] font-semibold whitespace-nowrap flex items-center gap-1 {{ $on ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}"
                   @if($on) aria-current="page" @endif
                   aria-label="{{ $s ? 'Tampilkan rating '.$s.' bintang' : 'Tampilkan semua rating' }}">{{ $s ?? 'Semua' }}@if($s)<span class="msr" style="font-size:16px" aria-hidden="true">star</span>@endif</a>
            @endforeach
        </nav>
    </div>

    {{-- Judul --}}
    <div class="pt-10 pb-8">
        <div class="{{ $kicker }}">{{ $tab === 'saya' ? 'ULASAN' : 'ULASAN DITERIMA' }}</div>
        <h1 class="mt-2.5 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">{{ $tab === 'saya' ? 'Ulasan Saya' : 'Ulasan Diterima' }}</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">
            {{ $tab === 'saya' ? 'Satu ulasan untuk setiap pesanan yang sudah Selesai.' : 'Ulasan dari pencari jasa untuk semua jasamu.' }}
        </p>
    </div>

    @if($tab === 'saya')
        {{-- p16-1: menunggu ulasan --}}
        <div class="mb-5">
            <div class="{{ $kicker }}">MENUNGGU ULASAN</div>
            <h2 class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold">
                {{ $pendingOrders->isEmpty() ? 'Semua pesanan sudah kamu ulas' : $pendingOrders->count() . ' pesanan belum kamu ulas' }}
            </h2>
        </div>
        @if($pendingOrders->isEmpty())
            <p class="text-[14px] leading-normal text-on-surface-muted bg-white border border-border rounded-3xl px-6 py-5">
                Pesanan yang sudah Selesai akan muncul di sini supaya kamu bisa memberi rating untuk penyedia jasa.
            </p>
        @else
            <ul class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-[18px]" role="list">
                @foreach($pendingOrders as $o)
                    <li class="{{ $card }} flex flex-col gap-3.5 transition duration-[250ms] ease-out hover:-translate-y-[3px] hover:shadow-card-hover">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-[76px] h-[60px] flex-none rounded-[14px]" style="background:repeating-linear-gradient(135deg,#E3ECF4 0 8px,#EDF3F8 8px 16px)" aria-hidden="true"></div>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <span class="self-start h-7 px-3 rounded-full bg-success-container text-on-success-container text-[13px] font-semibold flex items-center gap-[7px]"><span class="w-1.5 h-1.5 rounded-full bg-current"></span>Selesai</span>
                                <div class="text-[16px] leading-[1.3] font-semibold break-words">{{ $o->service?->judul ?? 'Jasa' }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 min-w-0">
                            <span aria-hidden="true" class="w-7 h-7 flex-none rounded-full bg-tint text-primary grid place-items-center text-[11px] font-bold">{{ $initials($o->service?->provider?->name) }}</span>
                            <span class="text-[13px] text-on-surface-muted truncate">{{ $o->service?->provider?->name ?? 'Penyedia' }} · selesai {{ $o->updated_at?->timezone('Asia/Jakarta')->translatedFormat('j M') }}</span>
                        </div>
                        <button type="button" @click="open(@js($modalRows['o' . $o->id]))"
                                class="self-start h-10 px-[18px] rounded-full bg-tint text-primary hover:bg-primary hover:text-white flex items-center gap-1.5 text-[14px] font-semibold transition-colors">
                            <span class="msr" style="font-size:18px" aria-hidden="true">rate_review</span>Beri Ulasan
                            <span class="sr-only">untuk {{ $o->service?->judul }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- p16-1: ulasan yang kamu tulis --}}
        <div class="mt-14 mb-5">
            <div class="{{ $kicker }}">ULASAN YANG KAMU TULIS</div>
            <h2 class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold">Ulasan yang Kamu Tulis</h2>
        </div>
    @else
        {{-- p16-3: rata-rata & sebaran bintang --}}
        <section class="{{ $card }} sm:p-8 mb-[18px]" aria-label="Ringkasan rating">
            <div class="grid grid-cols-1 md:grid-cols-[240px_1fr] gap-8 md:gap-10 items-center">
                <div class="flex flex-col gap-2.5">
                    <div class="{{ $kicker }}">RATA-RATA</div>
                    <span class="text-[48px] leading-none font-bold tracking-[-0.03em]">{{ number_format($average, 1, ',', '') }}</span>
                    <span role="img" aria-label="Rating {{ number_format($average, 1, ',', '') }} dari 5" class="inline-flex gap-px">{!! $starRow($average, 20) !!}</span>
                    <span class="text-[13px] text-on-surface-muted">{{ $receivedTotal }} ulasan dari {{ $completedOrders }} pesanan selesai</span>
                </div>
                <ul class="flex flex-col gap-2.5" role="list">
                    @foreach($ratingCounts as $r => $n)
                        @php($pct = $receivedTotal ? round($n / $receivedTotal * 100) : 0)
                        <li class="flex items-center gap-2.5 text-[13px] font-semibold">
                            <span class="w-3">{{ $r }}</span>
                            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" class="flex-none"><path d="{{ $starPath }}" fill="#3F749C"/></svg>
                            <span class="flex-1 h-2 rounded-full bg-tint-strong overflow-hidden" role="img" aria-label="{{ $n }} ulasan bintang {{ $r }}">
                                <span class="block h-full rounded-full bg-primary" style="width: {{ $pct }}%"></span>
                            </span>
                            <span class="w-6 text-right font-normal text-on-surface-muted">{{ $n }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Daftar ulasan --}}
    @if($reviews->isEmpty())
        <div class="min-h-[300px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px" aria-hidden="true">{{ $stars ? 'filter_alt_off' : 'reviews' }}</span></span>
            @if($stars)
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada ulasan {{ $stars }} bintang</div>
                <p class="max-w-[300px] text-[14px] leading-normal text-on-surface-muted">Pilih rating lain atau tampilkan semua ulasan.</p>
                <a href="{{ $filterUrl(null) }}" class="h-11 px-[22px] mt-2.5 rounded-full border border-border bg-white text-on-surface flex items-center text-[14px] font-bold">Tampilkan Semua Rating</a>
            @elseif($tab === 'saya')
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada ulasan yang kamu tulis</div>
                <p class="max-w-[320px] text-[14px] leading-normal text-on-surface-muted">Ulasanmu membantu mahasiswa lain memilih penyedia jasa yang tepat.</p>
            @else
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada ulasan diterima</div>
                <p class="max-w-[320px] text-[14px] leading-normal text-on-surface-muted">Ulasan dari pencari jasa akan tampil di sini setelah pesanan mereka selesai.</p>
            @endif
        </div>
    @else
        <ul class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-[18px]" role="list">
            @foreach($reviews as $r)
                @php($person = $tab === 'saya' ? $r->reviewedUser : $r->reviewer)
                <li class="{{ $card }} flex flex-col gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span aria-hidden="true" class="w-10 h-10 flex-none rounded-full bg-tint text-primary grid place-items-center text-[13px] font-bold">{{ $initials($person?->name) }}</span>
                        <div class="flex flex-col gap-0.5 min-w-0">
                            <div class="text-[15px] leading-[1.3] font-semibold truncate">{{ $person?->name ?? 'Pengguna' }}</div>
                            <span class="text-[13px] text-on-surface-muted truncate">{{ $r->order?->service?->judul ?? 'Jasa' }}</span>
                        </div>
                        @if($tab === 'saya')
                            <div class="ml-auto flex gap-1.5">
                                <button type="button" class="{{ $ibtn }} text-on-surface hover:border-secondary" aria-label="Ubah ulasan untuk {{ $r->order?->service?->judul }}"
                                        @click="open(@js($modalRows['r' . $r->id]))"><span class="msr" style="font-size:18px" aria-hidden="true">edit</span></button>
                                <button type="button" class="{{ $ibtn }} text-on-error-container hover:bg-error-container" aria-label="Hapus ulasan untuk {{ $r->order?->service?->judul }}"
                                        @click="del = @js($modalRows['r' . $r->id])"><span class="msr" style="font-size:18px" aria-hidden="true">delete</span></button>
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span role="img" aria-label="Rating {{ $r->rating }} dari 5" class="inline-flex gap-px">{!! $starRow($r->rating) !!}</span>
                        <span class="text-[14px] font-bold">{{ number_format($r->rating, 1, ',', '') }}</span>
                    </div>
                    @if($r->comment)
                        <p class="text-[15px] leading-normal break-words">{{ $r->comment }}</p>
                    @else
                        <p class="text-[14px] leading-normal text-on-surface-muted italic">Tanpa komentar.</p>
                    @endif
                    <span class="mt-auto text-[13px] text-on-surface-muted">{{ $r->created_at?->timezone('Asia/Jakarta')->isToday() ? 'Hari ini' : $r->created_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y') }}</span>
                </li>
            @endforeach
        </ul>

        @if($reviews->hasPages())
            <nav class="flex flex-wrap justify-between items-center gap-3 mt-8 text-[13px] text-on-surface-muted" aria-label="Halaman">
                <span>Menampilkan {{ $reviews->count() }} dari {{ $reviews->total() }} ulasan</span>
                <div class="flex gap-1.5">
                    @foreach(range(1, $reviews->lastPage()) as $p)
                        @if($p === $reviews->currentPage())
                            <span class="w-11 h-11 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $p }}</span>
                        @else
                            <a href="{{ $reviews->url($p) }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary">{{ $p }}</a>
                        @endif
                    @endforeach
                </div>
            </nav>
        @endif
    @endif

    @if($tab === 'saya')
        {{-- p16-2: modal beri/ubah ulasan --}}
        <div x-show="modal" x-cloak class="fixed inset-0 z-[51] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="close()">
            <form x-trap.noscroll.inert="modal" method="POST" :action="form.id ? form.update : @js(route('reviews.store'))" novalidate
                  role="dialog" aria-modal="true" aria-labelledby="reviewTitle"
                  class="w-full max-w-[520px] max-h-full overflow-y-auto bg-white rounded-3xl p-6 sm:p-8 flex flex-col gap-5" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)">
                @csrf
                <input type="hidden" name="_method" :value="form.id ? 'PUT' : 'POST'" value="POST">
                <input type="hidden" name="_review_id" :value="form.id">
                <template x-if="!form.id"><input type="hidden" name="order_id" :value="form.order_id"></template>

                <div class="flex justify-between items-start gap-3">
                    <div>
                        <div class="{{ $kicker }}" x-text="form.id ? 'UBAH ULASAN' : 'BERI ULASAN'">BERI ULASAN</div>
                        <h2 id="reviewTitle" class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold">Bagaimana hasilnya?</h2>
                    </div>
                    <button type="button" class="circ" aria-label="Tutup" @click="close()"><span class="msr" aria-hidden="true">close</span></button>
                </div>

                <div class="border border-border rounded-3xl p-3.5 flex items-center gap-3.5 min-w-0">
                    <div class="w-[76px] h-[60px] flex-none rounded-[14px]" style="background:repeating-linear-gradient(135deg,#E3ECF4 0 8px,#EDF3F8 8px 16px)" aria-hidden="true"></div>
                    <div class="flex flex-col gap-1 min-w-0">
                        <div class="text-[16px] leading-[1.3] font-semibold break-words" x-text="form.title"></div>
                        <span class="text-[13px] text-on-surface-muted break-words" x-text="form.meta"></span>
                    </div>
                </div>

                <fieldset class="flex flex-col gap-2 items-center">
                    <legend class="sr-only">Rating</legend>
                    <div class="flex gap-1 justify-center" @mouseleave="hover = 0">
                        @foreach(range(1, 5) as $i)
                            <label class="p-0.5 cursor-pointer rounded-lg has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-secondary" @mouseenter="hover = {{ $i }}">
                                <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model.number="form.rating" aria-label="{{ $i }} bintang">
                                <svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24"><path d="{{ $starPath }}" :fill="(hover || form.rating) >= {{ $i }} ? '#3F749C' : '#E0ECF6'" fill="#E0ECF6"/></svg>
                            </label>
                        @endforeach
                    </div>
                    <span class="text-[14px] font-semibold text-[#346284]" aria-live="polite"
                          x-text="(hover || form.rating) ? (hover || form.rating) + ' dari 5 · ' + labels[hover || form.rating] : 'Pilih 1 sampai 5 bintang'">Pilih 1 sampai 5 bintang</span>
                    @if($reviewErrors->has('rating'))
                        <span class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $reviewErrors->first('rating') }}</span>
                    @endif
                </fieldset>

                <div class="fld">
                    <label for="r_comment">Ulasan <span class="opt">(opsional)</span></label>
                    <textarea id="r_comment" name="comment" rows="4" maxlength="1000" class="inp" x-model="form.comment"
                              placeholder="Ceritakan hasil pekerjaan dan cara penyedia berkomunikasi."
                              @if($reviewErrors->has('comment')) aria-invalid="true" aria-describedby="r_comment_err" @endif></textarea>
                    @if($reviewErrors->has('comment') || $reviewErrors->has('order_id'))
                        <span id="r_comment_err" class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $reviewErrors->first('comment') ?: $reviewErrors->first('order_id') }}</span>
                    @endif
                </div>
                <span class="text-[13px] text-on-surface-muted">Satu ulasan untuk setiap pesanan.</span>

                <div class="flex justify-end gap-2.5">
                    <button type="button" class="h-12 px-[22px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="close()">Batal</button>
                    <button type="submit" class="h-12 px-[22px] rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Mengirim…"
                            x-text="form.id ? 'Simpan Ulasan' : 'Kirim Ulasan'">Kirim Ulasan</button>
                </div>
            </form>
        </div>

        {{-- p16-3: modal konfirmasi hapus --}}
        <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="close()">
            <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delReviewTitle" aria-describedby="delReviewDesc"
                 class="w-full max-w-[420px] bg-white rounded-3xl p-7 flex flex-col gap-2.5" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)">
                <span class="w-[52px] h-[52px] rounded-full bg-error-container text-on-error-container grid place-items-center"><span class="msr" style="font-size:26px" aria-hidden="true">delete</span></span>
                <h3 id="delReviewTitle" class="mt-2.5 text-[20px] leading-[1.3] font-bold">Hapus ulasan ini?</h3>
                <p id="delReviewDesc" class="text-[14px] leading-normal text-on-surface-muted">
                    Ulasanmu untuk "<span x-text="del?.title"></span>" akan dihapus dan rating penyedia dihitung ulang. Kamu bisa menulis ulasan baru untuk pesanan ini.
                </p>
                <form method="POST" :action="del?.destroy" class="grid grid-cols-2 gap-2.5 mt-3.5">
                    @csrf @method('DELETE')
                    <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="close()">Batal</button>
                    <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menghapus…">Hapus</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('reviewPage', (reopen, labels) => ({
            modal: false,
            del: null,
            hover: 0,
            labels,
            form: { rating: 0, comment: '', title: '', meta: '' },
            init() { if (reopen) this.open(reopen); },
            open(row) {
                this.form = Object.assign({ id: null, order_id: null, rating: 0, comment: '', title: '', meta: '' }, row);
                this.hover = 0;
                this.modal = true;
            },
            close() { this.modal = false; this.del = null; },
        }));
    });
</script>
@endpush
