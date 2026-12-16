@extends('layouts.admin')

@section('title', $category->nama_kategori . ' — SKENA Admin')
@section('page-title', 'Detail Kategori: ' . $category->nama_kategori)
@section('page-subtitle', 'PBI-05 (Sprint 1): Informasi kategori jasa beserta daftar jasa yang terhubung.')

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.categories.index') }}" class="text-xs text-primary hover:underline font-semibold inline-flex items-center gap-1">
            &larr; Kembali ke Daftar Kategori
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.categories.edit', $category) }}"
               class="h-10 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-xs font-semibold inline-flex items-center transition-colors">
                Edit Kategori
            </a>
            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori {{ $category->nama_kategori }}?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="h-10 px-5 rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold inline-flex items-center transition-colors">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-border p-6 shadow-card space-y-3">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-bold text-on-surface">{{ $category->nama_kategori }}</h2>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-tint text-primary">
                {{ $category->services_count }} jasa terhubung
            </span>
        </div>
        <p class="text-sm text-on-surface-muted">
            {{ $category->deskripsi ?? 'Belum ada deskripsi untuk kategori ini.' }}
        </p>
    </div>

    <div class="bg-white rounded-3xl border border-border overflow-hidden shadow-card">
        <div class="px-6 py-4 border-b border-border flex items-center justify-between">
            <h3 class="text-sm font-bold text-on-surface">Daftar Jasa dalam Kategori Ini</h3>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-border bg-surface-muted text-[11px] font-bold text-on-surface-muted uppercase tracking-wider">
                    <th class="py-3 px-6">Judul Jasa</th>
                    <th class="py-3 px-6">Penyedia</th>
                    <th class="py-3 px-6">Harga</th>
                    <th class="py-3 px-6">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border text-sm text-on-surface">
                @forelse ($category->services as $svc)
                    <tr class="hover:bg-surface-muted/50 transition">
                        <td class="py-3.5 px-6 font-semibold">
                            <a href="{{ route('services.show', $svc) }}" class="hover:text-primary hover:underline">
                                {{ $svc->judul }}
                            </a>
                        </td>
                        <td class="py-3.5 px-6 text-xs text-on-surface-muted">{{ $svc->provider?->name ?? '—' }}</td>
                        <td class="py-3.5 px-6 text-xs font-semibold text-primary">{{ $svc->formatted_harga }}</td>
                        <td class="py-3.5 px-6 text-xs">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $svc->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ ucfirst($svc->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-10 text-center text-xs text-on-surface-muted">
                            Belum ada jasa yang terdaftar pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
