@extends('layouts.admin')

@section('title', 'Edit Kategori Jasa — SKENA Admin')
@section('page-title', 'Edit Kategori Jasa')
@section('page-subtitle', 'PBI-05 (Sprint 1): Perbarui nama kategori atau deskripsi.')

@section('content')
<div class="max-w-2xl">
    <div class="mb-5">
        <a href="{{ route('admin.categories.index') }}" class="text-xs text-primary hover:underline font-semibold inline-flex items-center gap-1">
            &larr; Kembali ke Daftar Kategori
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-border p-8 shadow-card">
        <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-2">Nama Kategori <span class="text-red-500">*</span></label>
                <input type="text" name="nama_kategori" value="{{ old('nama_kategori', $category->nama_kategori) }}" required
                       class="w-full text-sm bg-surface-muted border border-border rounded-xl px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-[3px] focus:ring-tint-strong">
                @error('nama_kategori')
                    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-2">Deskripsi Kategori</label>
                <textarea name="deskripsi" rows="4"
                          class="w-full text-sm bg-surface-muted border border-border rounded-xl px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-[3px] focus:ring-tint-strong">{{ old('deskripsi', $category->deskripsi) }}</textarea>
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
                    Perbarui Kategori
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
