@extends('layouts.admin')

@section('title', 'Tambah Kategori Jasa — SKENA Admin')
@section('page-title', 'Tambah Kategori Jasa Baru')
@section('page-subtitle', 'PBI-05 (Sprint 1): Admin mendefinisikan kelompok kategori baru untuk katalog SKENA (FR-11).')

@section('content')
<div class="max-w-2xl">
    <div class="mb-5">
        <a href="{{ route('admin.categories.index') }}" class="text-xs text-primary hover:underline font-semibold inline-flex items-center gap-1">
            &larr; Kembali ke Daftar Kategori
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-border p-8 shadow-card">
        <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-6">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-2">Nama Kategori <span class="text-red-500">*</span></label>
                <input type="text" name="nama_kategori" value="{{ old('nama_kategori') }}" required
                       placeholder="Misal: Desain Grafis, Tutor Akademik, Pembuatan Web & IT..."
                       class="w-full text-sm bg-surface-muted border border-border rounded-xl px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-[3px] focus:ring-tint-strong">
                @error('nama_kategori')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-2">Deskripsi Kategori</label>
                <textarea name="deskripsi" rows="4"
                          placeholder="Penjelasan ringkas mengenai jenis keahlian atau ruang lingkup jasa dalam kategori ini..."
                          class="w-full text-sm bg-surface-muted border border-border rounded-xl px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-[3px] focus:ring-tint-strong">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-border">
                <a href="{{ route('admin.categories.index') }}"
                   class="h-11 px-5 rounded-full border border-border text-sm font-semibold text-on-surface-muted hover:text-on-surface inline-flex items-center">
                    Batal
                </a>
                <button type="submit"
                        class="h-11 px-6 rounded-full bg-primary hover:bg-primary-hover text-white text-sm font-semibold inline-flex items-center transition-colors">
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
