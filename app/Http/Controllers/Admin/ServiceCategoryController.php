<?php

namespace App\Http\Controllers\Admin;

use App\Events\AdminActionPerformed;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\ServiceCategory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ServiceCategoryController – PBI-05 Manajemen Kategori Jasa (FR-11)
 * PIC: Anindya Putri Prameswari
 *
 * Desain: p05-1 daftar + cari, p05-2 slide-over tambah/ubah,
 * p05-3 hapus (ditolak bila masih dipakai jasa), keadaan kosong, toast.
 * Setiap tambah/ubah/hapus dicatat ke Log Admin (PBI-03) lewat event AdminActionPerformed,
 * dalam satu transaksi dengan perubahan kategorinya agar data dan log selalu sinkron.
 */
class ServiceCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));

        $categories = ServiceCategory::withCount('services')
            ->search($search)
            ->orderBy('nama_kategori')
            ->paginate(15)
            ->withQueryString();

        $total = ServiceCategory::count();

        return view('admin.categories.index', compact('categories', 'search', 'total'));
    }

    /** Form tambah/ubah tampil sebagai slide-over di halaman daftar. */
    public function create()
    {
        return redirect()->route('admin.categories.index', ['tambah' => 1]);
    }

    public function show(ServiceCategory $category)
    {
        return redirect()->route('admin.categories.index', ['ubah' => $category->id]);
    }

    public function edit(ServiceCategory $category)
    {
        return redirect()->route('admin.categories.index', ['ubah' => $category->id]);
    }

    public function store(CategoryRequest $request)
    {
        $category = $this->guardDuplicateName(fn () => DB::transaction(function () use ($request) {
            $category = ServiceCategory::create($request->validated());

            AdminActionPerformed::dispatch($request->user(), 'kategori.tambah',
                "Menambah kategori \"{$category->nama_kategori}\"", $category);

            return $category;
        }));

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->nama_kategori}\" berhasil disimpan");
    }

    public function update(CategoryRequest $request, ServiceCategory $category)
    {
        $oldName = $category->nama_kategori;

        $this->guardDuplicateName(fn () => DB::transaction(function () use ($request, $category, $oldName) {
            $category->update($request->validated());

            // Simpan tanpa perubahan apa pun tidak perlu dicatat.
            if (! $category->wasChanged()) {
                return;
            }

            AdminActionPerformed::dispatch($request->user(), 'kategori.ubah',
                $oldName === $category->nama_kategori
                    ? "Mengubah kategori \"{$category->nama_kategori}\""
                    : "Mengubah kategori \"{$oldName}\" menjadi \"{$category->nama_kategori}\"",
                $category);
        }));

        return redirect()->route('admin.categories.index', $request->only('q', 'page'))
            ->with('success', "Kategori \"{$category->nama_kategori}\" berhasil disimpan");
    }

    public function destroy(Request $request, ServiceCategory $category)
    {
        $used = $category->services()->count();

        if ($used > 0) {
            return back()->with('error', "Kategori \"{$category->nama_kategori}\" masih dipakai {$used} jasa. Pindahkan jasa tersebut ke kategori lain sebelum menghapus.");
        }

        $name = $category->nama_kategori;
        DB::transaction(function () use ($request, $category, $name) {
            $category->delete();
            AdminActionPerformed::dispatch($request->user(), 'kategori.hapus', "Menghapus kategori \"{$name}\"", $category);
        });

        return back()->with('success', "Kategori \"{$name}\" berhasil dihapus");
    }

    /**
     * Dua admin yang menyimpan nama sama bersamaan bisa sama-sama lolos validasi;
     * indeks unik di database lalu menolak salah satunya. Tampilkan sebagai galat
     * validasi biasa, bukan halaman error 500.
     */
    private function guardDuplicateName(callable $action): mixed
    {
        try {
            return $action();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_kategori' => (new CategoryRequest())->messages()['nama_kategori.unique'],
            ])->errorBag('category');
        }
    }
}
