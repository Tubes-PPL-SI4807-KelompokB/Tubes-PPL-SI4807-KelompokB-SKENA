<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
<<<<<<< Updated upstream
=======
use App\Models\Favorite;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
>>>>>>> Stashed changes
use Illuminate\Http\Request;

/**
 * SearchController – FR-25
 * PIC: Rizal
 */
class SearchController extends Controller
{
    /** FR-25 – daftar */
    public function index()
    {
<<<<<<< Updated upstream
        return view('home.index');
    }

    /** FR-25 – form tambah */
    public function create() {}
=======
        $q    = trim((string) $request->query('q', ''));
        $cat  = array_key_exists($request->query('kategori'), self::CATEGORIES) ? $request->query('kategori') : null;
        $sort = array_key_exists($request->query('urut'), self::SORTS) ? $request->query('urut') : 'terbaru';
        $categoryId = filter_var($request->query('kategori_id'), FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $categoryId > 0
            && ServiceCategory::whereKey($categoryId)->exists() ? $categoryId : null;
        $minPrice = $this->validPrice($request->query('harga_min'));
        $maxPrice = $this->validPrice($request->query('harga_max'));
        $minRating = filter_var($request->query('rating_min'), FILTER_VALIDATE_INT);
        $minRating = $minRating !== false && in_array($minRating, range(1, 5), true) ? $minRating : null;
        $duration = trim((string) $request->query('durasi', ''));
        $duration = mb_strlen($duration) <= 100 ? $duration : '';

        // slug kelompok => id kategori di database
        $groups = ServiceCategory::pluck('nama_kategori', 'id')
            ->map(fn ($name) => $this->groupOf($name));

        $paginator = Service::active()
            ->with(['provider:id,name', 'category:id,nama_kategori'])
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($cat && !$categoryId, fn ($query) => $query->whereIn('category_id', $groups->filter(fn ($g) => $g === $cat)->keys()))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('judul', 'like', "%{$q}%")
                ->orWhere('deskripsi', 'like', "%{$q}%")
                ->orWhereHas('provider', fn ($p) => $p->where('name', 'like', "%{$q}%"))))
            ->when($minPrice !== null, fn ($query) => $query->where('harga', '>=', $minPrice))
            ->when($maxPrice !== null, fn ($query) => $query->where('harga', '<=', $maxPrice))
            ->when($duration !== '', fn ($query) => $query->where('durasi', 'like', "%{$duration}%"))
            ->when($minRating, fn ($query) => $query->whereIn(
                'provider_id',
                Review::visible()
                    ->select('reviewed_user_id')
                    ->groupBy('reviewed_user_id')
                    ->havingRaw('AVG(rating) >= ?', [$minRating])
            ))
            ->when($sort === 'termurah', fn ($query) => $query->orderBy('harga'))
            ->when($sort === 'termahal', fn ($query) => $query->orderByDesc('harga'))
            ->when($sort === 'rating', fn ($query) => $query->orderByDesc(
                Review::visible()
                    ->selectRaw('AVG(rating)')
                    ->whereColumn('reviewed_user_id', 'services.provider_id')
                    ->limit(1)
            ))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $favoriteIds = $request->user()
            ? Favorite::where('user_id', $request->user()->id)
                ->whereIn('service_id', $paginator->getCollection()->modelKeys())
                ->pluck('id', 'service_id')
            : collect();

        $reviewStats = Review::visible()
            ->whereIn('reviewed_user_id', $paginator->getCollection()->pluck('provider_id')->unique())
            ->selectRaw('reviewed_user_id, AVG(rating) as average_rating, COUNT(*) as review_count')
            ->groupBy('reviewed_user_id')
            ->get()
            ->keyBy('reviewed_user_id');

        $paginator->setCollection($paginator->getCollection()->map(
            fn (Service $s) => $this->toCard($s, $groups, $favoriteIds, $reviewStats)
        ));

        // Jumlah jasa aktif per kelompok kategori untuk tab filter
        $counts = Service::active()
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id')
            ->groupBy(fn ($total, $categoryId) => $groups[$categoryId] ?? null, true)
            ->map(fn ($items) => $items->sum());

        return view('home.index', [
            'services'   => $paginator,
            'total'      => $counts->sum(),
            'counts'     => $counts,
            'categories' => self::CATEGORIES,
            'sorts'      => self::SORTS,
            'q'          => $q,
            'cat'        => $cat,
            'sort'       => $sort,
            'categoryId' => $categoryId,
            'minPrice'   => $minPrice,
            'maxPrice'   => $maxPrice,
            'minRating'  => $minRating,
            'duration'   => $duration,
            'categoryName' => $categoryId ? ServiceCategory::whereKey($categoryId)->value('nama_kategori') : null,
        ]);
    }

    private function validPrice(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }

    /** Tentukan kelompok filter dari nama kategori di database */
    private function groupOf(?string $categoryName): ?string
    {
        $name = Str::lower((string) $categoryName);
>>>>>>> Stashed changes

    /** FR-25 – simpan */
    public function store(Request $request) {}

    /** FR-25 – detail */
    public function show($id) {}

    /** FR-25 – form edit */
    public function edit($id) {}

<<<<<<< Updated upstream
    /** FR-25 – update */
    public function update(Request $request, $id) {}

    /** FR-25 – hapus */
    public function destroy($id) {}
=======
    /** Bentuk data kartu katalog yang dipakai view home.index */
    private function toCard(Service $s, $groups, $favoriteIds, $reviewStats): array
    {
        $group = $groups[$s->category_id] ?? null;
        $stats = $reviewStats->get($s->provider_id);

        return [
            'id'         => $s->id,
            'favoriteId' => $favoriteIds[$s->id] ?? null,
            'img'        => self::IMAGES[$group] ?? 'jasa-ppt.jpg',
            'badge'      => $s->created_at?->gt(now()->subDays(14)) ? 'BARU' : 'JASA',
            'hot'        => false,
            'group'      => $group,
            'cat'        => $s->category?->nama_kategori ?? 'Lainnya',
            'rating'     => $stats ? round((float) $stats->average_rating, 1) : null,
            'reviews'    => $stats ? (int) $stats->review_count : 0,
            'title'      => $s->judul,
            'provider'   => $s->provider?->name ?? 'Penyedia SKENA',
            'providerId' => $s->provider_id,
            'priceLabel' => 'Mulai dari',
            'amount'     => (float) $s->harga,
            'unit'       => null,
            'price'      => $s->formatted_harga,
            'orderUrl'   => route('requests.create', ['service_id' => $s->id]),
        ];
    }
>>>>>>> Stashed changes
}
