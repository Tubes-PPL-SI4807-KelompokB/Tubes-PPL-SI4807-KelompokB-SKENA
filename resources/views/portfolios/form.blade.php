@extends('layouts.app')
@section('title', ($portfolio->exists ? 'Ubah Portofolio' : 'Tambah Portofolio') . ' — SKENA')

{{--
    PBI-06 Manajemen Portfolio — p06-2 tambah/ubah portofolio dengan pratinjau di detail jasa,
    termasuk galat unggah (p06-3).
--}}

@php
    $editing  = $portfolio->exists;
    $kicker   = 'text-[11px] leading-[1.2] font-bold tracking-[0.06em] text-primary';
    $user     = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $meta     = collect([$user->name, collect([$user->major, $user->angkatan])->filter()->implode(' ')])->filter()->implode(' · ');
    $err      = fn ($f) => $errors->has($f);
    $state = [
        'title'       => old('title', $portfolio->title),
        'description' => old('description', $portfolio->description),
        'service_id'  => (string) old('service_id', $portfolio->service_id ?? $services->first()?->id),
        'kind'        => old('kind', $editing ? $portfolio->kind : 'berkas'),
        'url'         => old('external_url', $portfolio->external_url),
        'visible'     => (bool) old('visible', $portfolio->status !== \App\Models\Portfolio::DISEMBUNYIKAN),
        'current'     => $portfolio->file_name,
        'services'    => $services->pluck('judul', 'id'),
    ];
@endphp

@section('content')
<div x-data="portfolioForm(@js($state))">
    <div class="pb-8">
        <a href="{{ route('portfolios.index') }}" class="inline-flex items-center gap-1 text-[14px] font-semibold text-on-surface-muted hover:text-on-surface">
            <span class="msr" style="font-size:18px" aria-hidden="true">arrow_back</span>Kembali ke Portofolio
        </a>
        <div class="mt-6 {{ $kicker }}">{{ $editing ? 'UBAH PORTOFOLIO' : 'TAMBAH PORTOFOLIO' }}</div>
        <h1 class="mt-2.5 text-[26px] sm:text-[32px] leading-[1.15] tracking-[-0.02em] font-bold">{{ $editing ? 'Ubah Portofolio' : 'Tambah Portofolio' }}</h1>
        <p class="mt-2.5 text-[15px] leading-normal text-on-surface-muted">Isi detail portofolio. Pratinjau menunjukkan tampilannya bagi pencari jasa.</p>
    </div>

    @if($services->isEmpty())
        <div class="min-h-[320px] rounded-3xl bg-white border border-border flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center"><span class="msr" style="font-size:30px" aria-hidden="true">storefront</span></span>
            <div class="mt-2 text-[18px] leading-[1.3] font-semibold">Buat jasa dulu</div>
            <p class="max-w-[320px] text-[14px] leading-normal text-on-surface-muted">Portofolio selalu terhubung ke salah satu jasamu. Tambahkan jasa, lalu kembali ke sini.</p>
            <a href="{{ route('services.create') }}" class="h-11 px-[22px] mt-2.5 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center gap-1.5 text-[14px] font-bold"><span class="msr" aria-hidden="true">add</span>Tambah Jasa</a>
        </div>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-[18px] items-start">
        {{-- Form --}}
        <form method="POST" action="{{ $editing ? route('portfolios.update', $portfolio) : route('portfolios.store') }}" enctype="multipart/form-data" novalidate
              class="bg-white border border-border rounded-3xl shadow-card p-6 sm:p-8 flex flex-col gap-[18px]">
            @csrf
            @if($editing) @method('PUT') @endif

            @if($errors->any())
                <p class="text-[14px] text-on-error-container bg-error-container rounded-[18px] px-[18px] py-3.5" role="alert">Periksa lagi isian yang ditandai merah.</p>
            @endif

            <div class="fld">
                <label for="p_title">Judul</label>
                <input id="p_title" name="title" class="inp" x-model="title" maxlength="150" required placeholder="Contoh: Slide Sidang Skripsi"
                       @if($err('title')) aria-invalid="true" aria-describedby="p_title_err" @endif>
                @error('title')<span id="p_title_err" class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>@enderror
            </div>

            <div class="fld">
                <label for="p_desc">Deskripsi <span class="opt">(opsional)</span></label>
                <textarea id="p_desc" name="description" rows="3" maxlength="1000" class="inp" x-model="description"
                          placeholder="Ceritakan singkat apa yang kamu kerjakan."
                          @if($err('description')) aria-invalid="true" aria-describedby="p_desc_err" @endif></textarea>
                @error('description')<span id="p_desc_err" class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>@enderror
            </div>

            <div class="fld">
                <label for="p_service">Jasa Terkait</label>
                <select id="p_service" name="service_id" class="inp" x-model="service_id" required
                        @if($err('service_id')) aria-invalid="true" aria-describedby="p_service_err" @endif>
                    @foreach($services as $s)
                        <option value="{{ $s->id }}">{{ $s->judul }}{{ $s->status === 'aktif' ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
                @error('service_id')<span id="p_service_err" class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>@enderror
            </div>

            <fieldset class="fld">
                <legend class="text-[14px] leading-[1.2] font-semibold mb-2">Jenis Bukti</legend>
                <div class="flex gap-0.5 p-[3px] h-12 items-center rounded-full bg-white border border-border">
                    @foreach(['berkas' => 'Unggah Berkas', 'tautan' => 'Tautan'] as $k => $label)
                        <label class="flex-1 h-10 rounded-full grid place-items-center text-[14px] font-semibold cursor-pointer whitespace-nowrap has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-secondary"
                               :class="kind === '{{ $k }}' ? 'bg-primary text-white' : 'text-on-surface-muted hover:text-on-surface'">
                            <input type="radio" name="kind" value="{{ $k }}" class="sr-only" x-model="kind">{{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div x-show="kind === 'berkas'" class="fld">
                <span class="sr-only" id="fileLabel">Berkas bukti</span>
                <label class="bg-white border border-dashed {{ $err('file') ? 'border-error' : 'border-secondary' }} rounded-3xl p-6 flex flex-col items-center gap-2 text-center cursor-pointer hover:bg-tint focus-within:ring-2 focus-within:ring-secondary">
                    <span class="msr text-primary" style="font-size:28px" aria-hidden="true" x-text="file || current ? 'task' : 'upload_file'">upload_file</span>
                    <span class="text-[14px] font-semibold text-primary break-all" x-text="file || (current ? 'Ganti berkas' : 'Unggah berkas')">Unggah berkas</span>
                    <span class="text-[13px] leading-[1.45] text-on-surface-muted"
                          x-text="file ? 'Berkas siap diunggah saat disimpan.' : (current ? 'Berkas saat ini: ' + current : 'PDF, JPG, atau PNG. Maksimal 10 MB.')">PDF, JPG, atau PNG. Maksimal 10 MB.</span>
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" aria-labelledby="fileLabel"
                           @if($err('file')) aria-invalid="true" aria-describedby="p_file_err" @endif
                           @change="file = $event.target.files[0]?.name || null">
                </label>
                @error('file')
                    <div id="p_file_err" class="flex flex-wrap gap-x-3 gap-y-1 items-center text-[13px] text-on-error-container">
                        <span class="flex gap-1.5 items-center"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>
                    </div>
                @enderror
            </div>

            <div x-show="kind === 'tautan'" x-cloak class="fld">
                <label for="p_url">Tautan Hasil Kerja</label>
                <input id="p_url" type="url" name="external_url" class="inp" x-model="url" maxlength="2048" placeholder="https://drive.google.com/…"
                       @if($err('external_url')) aria-invalid="true" aria-describedby="p_url_err" @endif>
                @error('external_url')<span id="p_url_err" class="flex gap-1.5 items-center text-[13px] text-on-error-container"><span class="msr" style="font-size:17px" aria-hidden="true">error</span>{{ $message }}</span>@enderror
            </div>

            <div class="flex justify-between items-center gap-4 px-5 py-4 rounded-[18px] border border-border">
                <div>
                    <div class="text-[14px] leading-[1.2] font-semibold" id="visLabel">Tampilkan di detail jasa</div>
                    <div class="mt-0.5 text-[13px] leading-[1.4] text-on-surface-muted" id="visDesc">Pencari jasa bisa melihat portofolio ini</div>
                </div>
                <input type="hidden" name="visible" :value="visible ? 1 : 0" value="{{ $state['visible'] ? 1 : 0 }}">
                <button type="button" class="switch" role="switch" aria-labelledby="visLabel" aria-describedby="visDesc"
                        :aria-checked="visible.toString()" aria-checked="{{ $state['visible'] ? 'true' : 'false' }}" @click="visible = !visible"></button>
            </div>

            <div class="flex justify-end gap-2.5">
                <a href="{{ route('portfolios.index') }}" class="h-12 px-[22px] rounded-full border border-border bg-white text-on-surface flex items-center text-[14px] font-bold">Batal</a>
                <button type="submit" class="h-12 px-[22px] rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold" data-loading="Menyimpan…">Simpan Portofolio</button>
            </div>
        </form>

        {{-- Pratinjau di detail jasa --}}
        <aside class="flex flex-col gap-3" aria-label="Pratinjau portofolio">
            <span class="text-[11px] font-bold tracking-[0.06em] text-on-surface-muted">PRATINJAU DI DETAIL JASA</span>
            <div class="bg-white border border-border rounded-3xl shadow-card p-3 flex flex-col gap-3">
                <div class="h-[220px] sm:h-[260px] rounded-[18px] grid place-items-center text-on-surface-muted" style="background:repeating-linear-gradient(135deg,#E3ECF4 0 8px,#EDF3F8 8px 16px)">
                    <span class="msr" style="font-size:40px" aria-hidden="true" x-text="kind === 'berkas' ? 'description' : 'link'">description</span>
                </div>
                <div class="px-2 pt-1 pb-2 flex flex-col gap-2.5 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="h-6 px-2.5 rounded-full bg-tint text-[#346284] text-[13px] leading-6 truncate" x-text="services[service_id] || 'Jasa'"></span>
                        <span class="ml-auto flex items-center gap-1 text-[13px] text-on-surface-muted whitespace-nowrap">
                            <span class="msr" style="font-size:16px" aria-hidden="true" x-text="kind === 'berkas' ? 'attach_file' : 'link'"></span>
                            <span x-text="kind === 'berkas' ? 'Berkas' : 'Tautan'"></span>
                        </span>
                    </div>
                    <div class="text-[18px] leading-[1.3] font-semibold break-words" x-text="title || 'Judul portofolio'"></div>
                    <p class="text-[14px] leading-normal text-on-surface-muted break-words" x-show="description" x-text="description"></p>
                    <div class="flex items-center gap-2 min-w-0">
                        <span aria-hidden="true" class="w-[30px] h-[30px] flex-none rounded-full bg-tint text-primary grid place-items-center text-[11px] font-bold">{{ $initials }}</span>
                        <span class="text-[13px] text-on-surface-muted truncate">{{ $meta }}</span>
                    </div>
                </div>
            </div>
            <div class="flex gap-2.5 items-center px-4 py-3 rounded-[18px] bg-tint text-[14px] text-on-surface-variant">
                <span class="msr text-primary" aria-hidden="true" x-text="visible ? 'info' : 'visibility_off'">info</span>
                <span x-text="visible ? 'Portofolio tampil di bagian Portofolio pada detail jasa terkait.' : 'Portofolio disembunyikan, hanya kamu yang bisa melihatnya.'"></span>
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('portfolioForm', (s) => ({
            title: s.title || '',
            description: s.description || '',
            service_id: s.service_id || '',
            kind: s.kind,
            url: s.url || '',
            visible: s.visible,
            current: s.current,
            services: s.services,
            file: null,
        }));
    });
</script>
@endpush
