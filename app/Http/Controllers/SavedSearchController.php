<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavedSearchRequest;
use App\Models\SavedSearch;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * SavedSearchController – PBI-08
 * PIC: Rizal
 */
class SavedSearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('urut', 'terbaru');

        $savedSearches = SavedSearch::where('user_id', $request->user()->id)
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$q}%")
                ->orWhere('keyword', 'like', "%{$q}%")))
            ->when($sort === 'lama', fn ($query) => $query->oldest())
            ->when($sort === 'nama', fn ($query) => $query->orderBy('name'))
            ->when(!in_array($sort, ['lama', 'nama'], true), fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        $categories = ServiceCategory::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        return view('saved-searches.index', compact('savedSearches', 'categories', 'q', 'sort'));
    }

    public function store(SavedSearchRequest $request)
    {
        SavedSearch::create([
            'user_id' => $request->user()->id,
            'name' => $request->validated('name'),
            'keyword' => $request->validated('keyword'),
            'filters' => $this->cleanFilters($request),
        ]);

        return redirect()->route('saved-searches.index')->with('success', 'Pencarian berhasil disimpan.');
    }

    public function update(SavedSearchRequest $request, SavedSearch $savedSearch)
    {
        Gate::authorize('update', $savedSearch);
        $savedSearch->update([
            'name' => $request->validated('name'),
            'keyword' => $request->validated('keyword'),
            'filters' => $this->cleanFilters($request),
        ]);

        return redirect()->route('saved-searches.index')->with('success', 'Pencarian tersimpan berhasil diperbarui.');
    }

    public function destroy(SavedSearch $savedSearch)
    {
        Gate::authorize('delete', $savedSearch);
        $savedSearch->delete();

        return redirect()->route('saved-searches.index')->with('success', 'Pencarian tersimpan berhasil dihapus.');
    }

    private function cleanFilters(SavedSearchRequest $request): array
    {
        return array_filter(
            $request->input('filters', []),
            fn ($value) => $value !== null && $value !== ''
        );
    }
}
