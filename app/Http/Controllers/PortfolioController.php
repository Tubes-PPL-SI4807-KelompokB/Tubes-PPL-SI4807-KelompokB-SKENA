<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortfolioRequest;
use App\Models\Portfolio;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * PortfolioController – PBI-06 Manajemen Portfolio (FR-12)
 *
 * Sesuai Claude Design "PBI-06 Portofolio":
 * p06-1 daftar portofolio (cari, filter Tampil/Disembunyikan, switch tampil),
 * p06-2 tambah/ubah dengan pratinjau di detail jasa, p06-3 hapus + keadaan kosong + galat unggah.
 */
class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $filter = array_key_exists($request->query('status'), Portfolio::FILTERS) ? $request->query('status') : 'semua';
        $search = trim((string) $request->query('q'));

        $portfolios = Portfolio::with('service:id,judul,provider_id')
            ->ownedBy($userId)
            ->when($filter !== 'semua', fn ($q) => $q->where('status', $filter))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $counts = Portfolio::ownedBy($userId)
            ->selectRaw("count(*) as total, sum(case when status = 'tampil' then 1 else 0 end) as tampil")
            ->first();

        return view('portfolios.index', [
            'portfolios' => $portfolios,
            'filter'     => $filter,
            'search'     => $search,
            'total'      => (int) $counts->total,
            'visible'    => (int) $counts->tampil,
        ]);
    }

    public function create(Request $request)
    {
        return view('portfolios.form', [
            'portfolio' => new Portfolio(['status' => Portfolio::TAMPIL, 'service_id' => $request->integer('service_id') ?: null]),
            'services'  => $this->myServices($request),
        ]);
    }

    public function store(PortfolioRequest $request)
    {
        $portfolio = $this->persist(new Portfolio(), $request);

        return redirect()->route('portfolios.index')
            ->with('success', "Portofolio \"{$portfolio->title}\" berhasil disimpan");
    }

    public function edit(Request $request, Portfolio $portfolio)
    {
        Gate::authorize('update', $portfolio);

        return view('portfolios.form', [
            'portfolio' => $portfolio,
            'services'  => $this->myServices($request),
        ]);
    }

    public function update(PortfolioRequest $request, Portfolio $portfolio)
    {
        Gate::authorize('update', $portfolio);

        $this->persist($portfolio, $request);

        return redirect()->route('portfolios.index')
            ->with('success', "Portofolio \"{$portfolio->title}\" berhasil diperbarui");
    }

    /** Switch "Tampil" di kartu portofolio. */
    public function toggleStatus(Portfolio $portfolio)
    {
        Gate::authorize('update', $portfolio);

        $portfolio->update(['status' => $portfolio->isVisible() ? Portfolio::DISEMBUNYIKAN : Portfolio::TAMPIL]);

        return back()->with('success', $portfolio->isVisible()
            ? "\"{$portfolio->title}\" sekarang tampil di detail jasa"
            : "\"{$portfolio->title}\" disembunyikan dari detail jasa");
    }

    public function destroy(Portfolio $portfolio)
    {
        Gate::authorize('delete', $portfolio);

        if ($portfolio->file_path) {
            Storage::disk('public')->delete($portfolio->file_path);
        }
        $portfolio->delete();

        return redirect()->route('portfolios.index')
            ->with('success', "Portofolio \"{$portfolio->title}\" berhasil dihapus");
    }

    private function myServices(Request $request)
    {
        return Service::where('provider_id', $request->user()->id)->orderBy('judul')->get(['id', 'judul', 'status']);
    }

    /**
     * Isi lalu simpan portofolio. Berkas lama baru dihapus setelah data tersimpan,
     * dan berkas baru dibuang lagi bila penyimpanan gagal, agar data tidak menunjuk
     * ke berkas yang sudah hilang dan tidak ada berkas yatim di storage.
     */
    private function persist(Portfolio $portfolio, PortfolioRequest $request): Portfolio
    {
        $oldFile = $portfolio->file_path;
        $this->fill($portfolio, $request);
        $newFile = $portfolio->file_path !== $oldFile ? $portfolio->file_path : null;

        try {
            $portfolio->save();
        } catch (\Throwable $e) {
            if ($newFile) {
                Storage::disk('public')->delete($newFile);
            }
            throw $e;
        }

        if ($oldFile && $oldFile !== $portfolio->file_path) {
            Storage::disk('public')->delete($oldFile);
        }

        return $portfolio;
    }

    private function fill(Portfolio $portfolio, PortfolioRequest $request): Portfolio
    {
        $portfolio->fill([
            'service_id'  => $request->service()->id,
            'title'       => $request->validated('title'),
            'description' => $request->validated('description'),
            'status'      => $request->boolean('visible') ? Portfolio::TAMPIL : Portfolio::DISEMBUNYIKAN,
        ]);

        if ($request->validated('kind') === 'tautan') {
            $portfolio->file_path = null;
            $portfolio->external_url = $request->validated('external_url');
        } elseif ($request->hasFile('file')) {
            $portfolio->file_path = $request->file('file')->store('portfolios', 'public');
            $portfolio->external_url = null;
        }

        return $portfolio;
    }
}
