@extends('layouts.app')
@section('title', 'Skill Saya — SKENA')

{{--
    PBI-02 Manajemen Skill — sesuai Claude Design "PBI-02 Skill":
    p02-1 daftar skill (cari, filter kategori, tandai unggulan),
    p02-2 slide-over tambah/ubah skill, p02-3 modal hapus + keadaan kosong + galat isian.
    Toast sukses dari layout (session 'success').
--}}

@php
    $categories = \App\Models\Skill::CATEGORIES;
    $levels     = \App\Models\UserSkill::LEVELS;
    $kicker     = 'text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary';
    $ibtn       = 'w-9 h-9 rounded-full border border-border bg-white grid place-items-center';

    $rows = $skills->getCollection()->map(fn ($s) => [
        'id' => $s->id, 'name' => $s->skill->name, 'category' => $s->skill->category, 'proficiency' => $s->proficiency,
        'amount' => $s->experience_form['amount'], 'unit' => $s->experience_form['unit'], 'featured' => $s->is_featured,
        'proof_name' => $s->proof_name, 'update' => route('skills.update', $s), 'destroy' => route('skills.destroy', $s),
    ])->keyBy('id');

    $skillErrors = $errors->getBag('skill');
    $reopen = $skillErrors->any() ? [
        'id' => old('_skill_id'), 'name' => old('name'), 'category' => old('category'), 'proficiency' => old('proficiency'),
        'amount' => old('experience_amount'), 'unit' => old('experience_unit'), 'featured' => (bool) old('is_featured'),
        'proof_name' => old('_skill_id') ? ($rows[(int) old('_skill_id')]['proof_name'] ?? null) : null,
        'update' => old('_skill_id') ? route('skills.update', old('_skill_id')) : null,
    ] : (request()->boolean('tambah') ? [] : null);

    $err = fn ($f) => $skillErrors->has($f);
    $filterUrl = fn ($cat) => route('skills.index', array_filter(['kategori' => $cat, 'q' => $search ?: null]));
@endphp

@section('content')
<div x-data="skillPage(@js($reopen))" @keydown.escape.window="close()">

    {{-- Toolbar: cari, filter kategori, tambah --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('skills.index') }}" role="search"
              class="h-11 w-full md:w-[300px] px-5 rounded-full border border-border bg-white flex items-center gap-2.5 focus-within:border-primary">
            <span class="msr text-on-surface-muted" aria-hidden="true">search</span>
            <label for="skillSearch" class="sr-only">Cari skill</label>
            <input id="skillSearch" type="search" name="q" value="{{ $search }}" placeholder="Cari skill…"
                   class="flex-1 min-w-0 border-0 outline-none bg-transparent text-[15px] text-on-surface placeholder:text-on-surface-muted">
            @if($category)<input type="hidden" name="kategori" value="{{ $category }}">@endif
        </form>
        <nav class="flex gap-2 md:ml-auto max-w-full overflow-x-auto" aria-label="Filter kategori skill">
            @foreach([null => 'Semua'] + array_combine($categories, $categories) as $key => $label)
                @php($on = $category === ($key ?: null))
                <a href="{{ $filterUrl($key ?: null) }}"
                   class="h-11 px-5 rounded-full border text-[14px] font-semibold whitespace-nowrap flex items-center {{ $on ? 'bg-primary border-primary text-white' : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}"
                   @if($on) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <button type="button" @click="open(null)"
                class="h-11 px-[22px] w-full md:w-auto justify-center rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-bold whitespace-nowrap">
            <span class="msr" aria-hidden="true">add</span>Tambah Skill
        </button>
    </div>

    {{-- Judul --}}
    <div class="pt-10 pb-8">
        <div class="{{ $kicker }}">SKILL SAYA</div>
        <h1 class="mt-2.5 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">Skill Saya</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">
            Skill unggulan tampil di profil dan detail jasa.@if($total) {{ $total }} skill · {{ $featured }} unggulan.@endif
        </p>
    </div>

    @if($skills->isEmpty())
        {{-- p02-3: keadaan kosong --}}
        <div class="min-h-[420px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px" aria-hidden="true">{{ $total ? 'search_off' : 'workspace_premium' }}</span></span>
            @if($total)
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Tidak ada skill yang cocok</div>
                <p class="max-w-[300px] text-[14px] leading-normal text-on-surface-muted">Coba kata kunci lain atau tampilkan semua kategori.</p>
                <a href="{{ route('skills.index') }}" class="h-11 px-[22px] mt-2.5 rounded-full border border-border bg-white text-on-surface flex items-center text-[14px] font-bold">Tampilkan Semua Skill</a>
            @else
                <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Belum ada skill</div>
                <p class="max-w-[300px] text-[14px] leading-normal text-on-surface-muted">Skill yang kamu tambahkan akan tampil di sini dan di profilmu.</p>
                <button type="button" @click="open(null)" class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-bold"><span class="msr" aria-hidden="true">add</span>Tambah Skill</button>
            @endif
        </div>
    @else
        {{-- p02-1: kartu skill --}}
        <ul class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-[18px]" role="list">
            @foreach($skills as $s)
                <li class="bg-white border border-border rounded-3xl p-6 shadow-card transition duration-[250ms] ease-out hover:-translate-y-[3px] hover:shadow-card-hover flex flex-col gap-4 min-w-0">
                    <div class="flex items-center gap-2.5">
                        <span class="h-6 px-2.5 rounded-full bg-tint text-[#346284] text-[13px] leading-6 whitespace-nowrap">{{ $s->skill->category }}</span>
                        <form method="POST" action="{{ route('skills.featured', $s) }}" class="ml-auto">
                            @csrf @method('PATCH')
                            <button type="submit" aria-pressed="{{ $s->is_featured ? 'true' : 'false' }}"
                                    aria-label="{{ $s->is_featured ? 'Hapus '.$s->skill->name.' dari unggulan' : 'Tandai '.$s->skill->name.' sebagai unggulan' }}"
                                    class="h-8 px-3 rounded-full border flex items-center gap-1.5 text-[13px] font-semibold {{ $s->is_featured ? 'bg-tint-strong border-tint-strong text-[#346284]' : 'bg-white border-border text-on-surface-muted hover:text-on-surface' }}">
                                @if($s->is_featured)
                                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" class="flex-none"><path d="M6 3h12a1 1 0 011 1v17l-7-4-7 4V4a1 1 0 011-1z" fill="#3F749C"/></svg>
                                @else
                                    <span class="msr" style="font-size:18px" aria-hidden="true">bookmark</span>
                                @endif
                                Unggulan
                            </button>
                        </form>
                    </div>

                    <h2 class="text-[18px] leading-[1.3] font-semibold break-words">{{ $s->skill->name }}</h2>

                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="text-[13px] leading-none font-semibold">{{ $s->level_label }}</span>
                            <span class="ml-auto text-[12px] leading-normal text-on-surface-muted" aria-hidden="true">Pemula · Menengah · Mahir</span>
                        </div>
                        <div role="img" aria-label="Tingkat {{ $s->level_label }}" class="flex gap-1">
                            @foreach(range(1, 3) as $n)
                                <span class="flex-1 h-1.5 rounded-full {{ $n <= $s->level_rank ? 'bg-primary' : 'bg-tint-strong' }}"></span>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 text-[14px] leading-normal text-on-surface-muted">
                        <span class="msr" style="font-size:18px" aria-hidden="true">schedule</span>{{ $s->experience_label }}
                    </div>

                    <div class="flex">
                        @if($s->proof_url)
                            <a href="{{ $s->proof_url }}" target="_blank" rel="noopener"
                               class="max-w-full h-[30px] px-3 rounded-full border border-border flex items-center gap-1.5 text-[13px] text-on-surface-variant hover:border-secondary"
                               aria-label="Lihat bukti keahlian {{ $s->proof_name }} (tab baru)">
                                <span class="msr text-primary" style="font-size:16px" aria-hidden="true">{{ $s->proof_is_image ? 'image' : 'description' }}</span>
                                <span class="truncate">{{ $s->proof_name ?: 'Bukti keahlian' }}</span>
                            </a>
                        @else
                            <span class="h-[30px] px-3 rounded-full border border-dashed border-border flex items-center gap-1.5 text-[13px] text-on-surface-muted">
                                <span class="msr" style="font-size:16px" aria-hidden="true">upload_file</span>Belum ada bukti keahlian
                            </span>
                        @endif
                    </div>

                    <div class="h-px bg-border mt-auto"></div>

                    <div class="flex items-center gap-1.5">
                        <span class="text-[13px] leading-normal text-on-surface-muted">Diperbarui {{ $s->updated_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y') }}</span>
                        <button type="button" class="{{ $ibtn }} ml-auto text-on-surface hover:border-secondary" aria-label="Ubah {{ $s->skill->name }}"
                                @click="open(@js($rows[$s->id]))"><span class="msr" style="font-size:18px" aria-hidden="true">edit</span></button>
                        <button type="button" class="{{ $ibtn }} text-on-error-container hover:bg-error-container" aria-label="Hapus {{ $s->skill->name }}"
                                @click="del = @js($rows[$s->id])"><span class="msr" style="font-size:18px" aria-hidden="true">delete</span></button>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($skills->hasPages())
            <nav class="flex flex-wrap justify-between items-center gap-3 mt-8 text-[13px] text-on-surface-muted" aria-label="Halaman">
                <span>Menampilkan {{ $skills->count() }} dari {{ $skills->total() }} skill</span>
                <div class="flex gap-1.5">
                    @foreach(range(1, $skills->lastPage()) as $p)
                        @if($p === $skills->currentPage())
                            <span class="w-11 h-11 rounded-full bg-primary text-white grid place-items-center font-semibold" aria-current="page">{{ $p }}</span>
                        @else
                            <a href="{{ $skills->url($p) }}" class="w-11 h-11 rounded-full border border-border bg-white grid place-items-center hover:border-secondary">{{ $p }}</a>
                        @endif
                    @endforeach
                </div>
            </nav>
        @endif
    @endif

    {{-- p02-2: slide-over tambah/ubah skill --}}
    <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-50" style="background:rgba(15,23,42,0.32)" @click="close()"></div>
    <aside x-show="drawer" x-cloak x-trap.noscroll.inert="drawer" role="dialog" aria-modal="true" aria-labelledby="skillTitle"
           class="fixed top-0 right-0 bottom-0 z-[51] w-full max-w-[500px] bg-white sm:rounded-l-3xl overflow-y-auto" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)"
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <form method="POST" :action="action" action="{{ route('skills.store') }}" enctype="multipart/form-data" novalidate
              class="min-h-full flex flex-col gap-[22px] px-6 py-8 sm:p-8">
            @csrf
            <input type="hidden" name="_method" :value="form.id ? 'PUT' : 'POST'" value="POST">
            <input type="hidden" name="_skill_id" :value="form.id">

            <div class="flex justify-between items-start gap-3">
                <div>
                    <div class="{{ $kicker }}">SKILL</div>
                    <h2 id="skillTitle" class="mt-2 text-[24px] leading-[1.25] tracking-[-0.01em] font-bold" x-text="form.id ? 'Ubah Skill' : 'Tambah Skill'">Tambah Skill</h2>
                </div>
                <button type="button" class="circ" aria-label="Tutup" @click="close()"><span class="msr" aria-hidden="true">close</span></button>
            </div>

            <div class="flex flex-col gap-[18px] flex-1">
                <div class="fld">
                    <label for="s_name">Nama Skill</label>
                    <input id="s_name" name="name" class="inp" x-model="form.name" x-ref="first" maxlength="100" required
                           placeholder="Contoh: Desain Presentasi" autocomplete="off"
                           @if($err('name')) aria-invalid="true" aria-describedby="s_name_err" @endif>
                    @error('name', 'skill')
                        <span id="s_name_err" class="flex gap-1.5 items-center text-[13px] leading-[1.45] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>
                    @enderror
                </div>

                <div class="fld">
                    <label for="s_category">Kategori</label>
                    <select id="s_category" name="category" class="inp" x-model="form.category" required
                            @if($err('category')) aria-invalid="true" aria-describedby="s_cat_err" @endif>
                        @foreach($categories as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                    @error('category', 'skill')
                        <span id="s_cat_err" class="flex gap-1.5 items-center text-[13px] leading-[1.45] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>
                    @enderror
                </div>

                <fieldset class="fld">
                    <legend class="text-[14px] leading-[1.2] font-semibold mb-2">Tingkat Kemahiran</legend>
                    <div class="flex gap-0.5 p-[3px] h-12 items-center rounded-full bg-white border {{ $err('proficiency') ? 'border-error' : 'border-border' }}">
                        @foreach($levels as $key => $label)
                            <label class="flex-1 h-10 rounded-full grid place-items-center text-[14px] font-semibold cursor-pointer whitespace-nowrap has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-secondary"
                                   :class="form.proficiency === @js($key) ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-on-surface'">
                                <input type="radio" name="proficiency" value="{{ $key }}" class="sr-only" x-model="form.proficiency">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('proficiency', 'skill')
                        <span class="flex gap-1.5 items-center text-[13px] leading-[1.45] text-on-error-container mt-2"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>
                    @enderror
                </fieldset>

                <fieldset class="fld">
                    <legend class="text-[14px] leading-[1.2] font-semibold mb-2">Lama Pengalaman</legend>
                    <div class="grid grid-cols-2 gap-2.5">
                        <input type="number" name="experience_amount" class="inp" x-model="form.amount" min="0" max="99" inputmode="numeric" required
                               aria-label="Jumlah" @if($err('experience_amount')) aria-invalid="true" aria-describedby="s_exp_err" @endif>
                        <select name="experience_unit" class="inp" x-model="form.unit" aria-label="Satuan">
                            <option value="bulan">Bulan</option>
                            <option value="tahun">Tahun</option>
                        </select>
                    </div>
                    @if($err('experience_amount') || $err('experience_unit'))
                        <span id="s_exp_err" class="flex gap-1.5 items-center text-[13px] leading-[1.45] text-on-error-container mt-2"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $skillErrors->first('experience_amount') ?: $skillErrors->first('experience_unit') }}</span>
                    @endif
                </fieldset>

                <div class="fld">
                    <span class="text-[14px] leading-[1.2] font-semibold" id="proofLabel">Bukti Keahlian <span class="opt">(opsional)</span></span>
                    <label class="bg-white border border-dashed {{ $err('proof') ? 'border-error' : 'border-secondary' }} rounded-3xl p-6 flex flex-col items-center gap-2 text-center cursor-pointer hover:bg-tint focus-within:ring-2 focus-within:ring-secondary">
                        <span class="msr text-primary" style="font-size:28px" aria-hidden="true" x-text="file || form.proof_name ? 'task' : 'upload_file'">upload_file</span>
                        <span class="text-[14px] leading-[1.2] font-semibold text-primary break-all"
                              x-text="file ? file : (form.proof_name ? 'Ganti berkas' : 'Unggah berkas')">Unggah berkas</span>
                        <span class="text-[13px] leading-[1.45] text-on-surface-muted"
                              x-text="file ? 'Berkas siap diunggah saat disimpan.' : (form.proof_name ? 'Berkas saat ini: ' + form.proof_name : 'Sertifikat atau tangkapan layar hasil. PDF, JPG, atau PNG, maks. 2 MB.')">Sertifikat atau tangkapan layar hasil. PDF, JPG, atau PNG, maks. 2 MB.</span>
                        <input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" aria-labelledby="proofLabel"
                               @if($err('proof')) aria-invalid="true" aria-describedby="s_proof_err" @endif
                               @change="file = $event.target.files[0]?.name || null">
                    </label>
                    @error('proof', 'skill')
                        <span id="s_proof_err" class="flex gap-1.5 items-center text-[13px] leading-[1.45] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex justify-between items-center gap-4 px-5 py-4 rounded-[18px] border border-border">
                    <div>
                        <div class="text-[14px] leading-[1.2] font-semibold" id="featLabel">Tandai sebagai skill unggulan</div>
                        <div class="mt-0.5 text-[13px] leading-[1.4] text-on-surface-muted" id="featDesc">Tampil di profil dan detail jasa</div>
                    </div>
                    <input type="hidden" name="is_featured" :value="form.featured ? 1 : 0" value="0">
                    <button type="button" class="switch" role="switch" aria-labelledby="featLabel" aria-describedby="featDesc"
                            :aria-checked="form.featured.toString()" aria-checked="false" @click="form.featured = !form.featured"></button>
                </div>
            </div>

            <div class="flex justify-end gap-2.5">
                <button type="button" class="h-12 px-[22px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="close()">Batal</button>
                <button type="submit" class="h-12 px-[22px] rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">Simpan Skill</button>
            </div>
        </form>
    </aside>

    {{-- p02-3: modal konfirmasi hapus --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="close()">
        <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delSkillTitle" aria-describedby="delSkillDesc"
             class="w-full max-w-[420px] bg-white rounded-3xl p-7 flex flex-col gap-2.5" style="box-shadow:0 20px 35px -8px rgba(63,116,156,0.16)">
            <span class="w-[52px] h-[52px] rounded-full bg-error-container text-on-error-container grid place-items-center"><span class="msr" style="font-size:26px" aria-hidden="true">delete</span></span>
            <h3 id="delSkillTitle" class="mt-2.5 text-[20px] leading-[1.3] font-bold break-words">Hapus skill "<span x-text="del?.name"></span>"?</h3>
            <p id="delSkillDesc" class="text-[14px] leading-normal text-on-surface-muted">Skill dan bukti keahliannya akan dihapus dari profil. Jasa yang memakai skill ini tetap ada.</p>
            <form method="POST" :action="del?.destroy" class="grid grid-cols-2 gap-2.5 mt-3.5">
                @csrf @method('DELETE')
                <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="close()">Batal</button>
                <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menghapus…">Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('skillPage', (reopen) => ({
            drawer: false,
            del: null,
            file: null,
            action: @js(route('skills.store')),
            form: { featured: false },
            init() { if (reopen) this.open(reopen); },
            open(s) {
                const blank = { id: '', name: '', category: @js($category ?? $categories[0]), proficiency: 'pemula', amount: 0, unit: 'bulan', featured: false, proof_name: null };
                this.form = Object.assign({}, blank, s || {});
                ['id', 'name', 'amount'].forEach(k => { if (this.form[k] === null) this.form[k] = blank[k]; });
                if (!this.form.category) this.form.category = blank.category;
                if (!this.form.proficiency) this.form.proficiency = blank.proficiency;
                if (!this.form.unit) this.form.unit = blank.unit;
                this.form.featured = !!this.form.featured;
                this.file = null;
                this.action = this.form.id && this.form.update ? this.form.update : @js(route('skills.store'));
                this.drawer = true;
                this.$nextTick(() => setTimeout(() => this.$refs.first && this.$refs.first.focus(), 60));
            },
            close() { this.drawer = false; this.del = null; },
        }));
    });
</script>
@endpush
