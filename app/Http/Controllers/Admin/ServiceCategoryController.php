        return view('admin.categories.show', compact('category'));
    }
    /**
     * Menampilkan form edit kategori jasa.
     */
    public function edit(ServiceCategory $category)
    {
        return view('admin.categories.edit', compact('category'));
    }
    /**
     * Memperbarui data kategori jasa.
     */
    public function update(CategoryRequest $request, ServiceCategory $category)
    {
        $category->update($request->validated());
        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori jasa berhasil diperbarui.');
    }
    /**
     * Menghapus kategori jasa.
     * Mencegah penghapusan jika kategori masih memiliki jasa terkait.
     */
    public function destroy(ServiceCategory $category)
    {
        if ($category->services()->count() > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh beberapa jasa aktif.');
        }
        $category->delete();
        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori jasa berhasil dihapus.');
    }
}
