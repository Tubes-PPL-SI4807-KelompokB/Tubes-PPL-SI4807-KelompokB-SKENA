<?php

namespace App\Http\Controllers;

use App\Http\Requests\FavoriteRequest;
use App\Models\Favorite;
use App\Models\ModerasiKonten;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * FavoriteController – PBI-07
 * PIC: Rizal
 */
class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->integer('category') ?: null;
        $sort = $request->query('urut', 'terbaru');

        $favorites = Favorite::with([
                'service:id,provider_id,category_id,judul,deskripsi,harga,durasi,status',
                'service.category:id,nama_kategori',
                'service.provider:id,name',
            ])
            ->where('user_id', $request->user()->id)
            // Jasa yang disembunyikan/dihapus moderasi (PBI-03) tidak ditampilkan.
            ->whereNotIn('service_id', ModerasiKonten::hiddenIds('service'))
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();
                $query->whereHas('service', fn ($service) =>
                    $service->where('judul', 'like', "%{$keyword}%")
                        ->orWhere('deskripsi', 'like', "%{$keyword}%")
                );
            })
            ->when($categoryId, fn ($query) => $query->whereHas('service', fn ($service) =>
                $service->where('category_id', $categoryId)
            ))
            ->when($sort === 'lama', fn ($query) => $query->oldest())
            ->when($sort !== 'lama', fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        $categories = ServiceCategory::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        return view('favorites.index', compact('favorites', 'categories', 'categoryId', 'sort'));
    }

    public function store(FavoriteRequest $request)
    {
        Favorite::create([
            'user_id' => $request->user()->id,
            'service_id' => $request->validated('service_id'),
            'note' => $request->validated('note'),
        ]);

        return redirect()->route('favorites.index')->with('success', 'Jasa berhasil ditambahkan ke wishlist.');
    }

    public function update(FavoriteRequest $request, Favorite $favorite)
    {
        Gate::authorize('update', $favorite);
        $favorite->update(['note' => $request->validated('note')]);

        return redirect()->route('favorites.index')->with('success', 'Catatan favorit berhasil diperbarui.');
    }

    public function destroy(Favorite $favorite)
    {
        Gate::authorize('delete', $favorite);
        $favorite->delete();

        return redirect()->route('favorites.index')->with('success', 'Jasa berhasil dihapus dari wishlist.');
    }
}
