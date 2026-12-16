@extends('layouts.app')

@section('title', 'Edit Karya Portfolio - SKENA')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <a href="{{ route('portfolios.index') }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium flex items-center gap-1 mb-1">
                &larr; Kembali ke Kelola Portfolio
            </a>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Karya Portfolio</h1>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form action="{{ route('portfolios.update', $portfolio) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Karya <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" value="{{ old('judul', $portfolio->judul) }}" required
                       class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('judul')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tautkan ke Jasa</label>
                <select name="service_id"
                        class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Pilih jasa yang relevan</option>
                    @foreach ($services as $svc)
                        <option value="{{ $svc->service_id }}" {{ old('service_id', $portfolio->service_id) == $svc->service_id ? 'selected' : '' }}>
                            {{ $svc->judul }} ({{ $svc->category?->nama_kategori }})
                        </option>
                    @endforeach
                </select>
                @error('service_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Singkat</label>
                <textarea name="deskripsi" rows="3"
                          class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('deskripsi', $portfolio->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Berkas Saat Ini & Ganti Berkas -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Berkas Karya</label>
                @if ($portfolio->berkas_tautan)
                    <div class="mb-3 p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 truncate max-w-sm">
                                Berkas saat ini:
                                <a href="{{ $portfolio->file_url }}" target="_blank" rel="noopener" class="font-bold text-blue-600 hover:underline">
                                    {{ basename($portfolio->berkas_tautan) }}
                                </a>
                            </span>
                            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 font-semibold shrink-0">{{ $portfolio->media_type }}</span>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 cursor-pointer">
                            <input type="checkbox" name="hapus_berkas" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus berkas/tautan saat ini</span>
                        </label>
                    </div>
                @endif

                <div class="border-2 border-dashed border-slate-200 rounded-2xl p-5 text-center bg-slate-50">
                    <p class="text-xs text-slate-600 font-medium">Unggah berkas baru (kosongkan jika tidak ingin mengubah)</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Format: JPG, PNG, atau PDF &bull; Maks. 5 MB</p>
                    <input type="file" name="berkas" accept=".jpg,.jpeg,.png,.pdf" class="mt-3 text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                </div>
                @error('berkas')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tautan Eksternal (Opsional)</label>
                <input type="url" name="tautan_eksternal" value="{{ old('tautan_eksternal', $portfolio->isExternalUrl() ? $portfolio->berkas_tautan : '') }}"
                       placeholder="Mis. https://youtube.com/watch?v=... atau link Google Drive"
                       class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('tautan_eksternal')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="status_tampil" value="1" id="status_tampil"
                       {{ old('status_tampil', $portfolio->status_tampil) ? 'checked' : '' }}
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <label for="status_tampil" class="text-xs text-slate-600 cursor-pointer">
                    Tampilkan di profil publik dan halaman detail jasa
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('portfolios.index') }}" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 rounded-xl hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                    Perbarui Karya
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
