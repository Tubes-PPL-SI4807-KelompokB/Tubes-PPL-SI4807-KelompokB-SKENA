<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\ModerasiKonten;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

/**
 * SearchController – FR-25 (Jelajahi Jasa)
 * PIC: Rizal
 */
class SearchController extends Controller
{
    /** Kategori: slug => label */
    public const CATEGORIES = [
        'desain'  => 'Desain',
        'data'    => 'Olah Data',
        'video'   => 'Video',
        'tutor'   => 'Tutor',
        'dokumen' => 'Dokumen',
        'web'     => 'Web',
    ];

    public const SORTS = [
        'terbaru'  => 'Terbaru',
        'rating'   => 'Rating tertinggi',
        'termurah' => 'Harga termurah',
        'termahal' => 'Harga termahal',
    ];

    /** Gambar sampul per kelompok kategori (sampai jasa punya foto sendiri) */
    private const IMAGES = [
        'desain'  => 'jasa-ppt.jpg',
        'data'    => 'jasa-olah-data.jpg',
        'video'   => 'jasa-video.jpg',
        'tutor'   => 'jasa-tutor-koding.jpg',
        'dokumen' => 'jasa-dokumen.jpg',
        'web'     => 'jasa-web.jpg',
    ];

    /** Kata kunci nama kategori (tabel service_categories) => slug filter */
    private const KEYWORDS = [
        'desain' => 'desain', 'foto' => 'desain',
        'data'   => 'data',   'office' => 'data', 'excel' => 'data',
        'video'  => 'video',  'animasi' => 'video',
        'tutor'  => 'tutor',  'akademik' => 'tutor',
        'dokumen' => 'dokumen', 'tulis' => 'dokumen',
        'web'    => 'web',    'teknologi' => 'web',
    ];

    /** FR-25 – daftar jasa aktif dengan pencarian, filter kategori, dan urutan */
    public function index(Request $request)
    {
        $hasReviewSchema = Schema::hasColumn('reviews', 'reviewed_user_id')
            && Schema::hasColumn('reviews', 'rating')
            && Schema::hasColumn('reviews', 'status');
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
            ->when($minRating !== null && $hasReviewSchema, fn ($query) => $query->whereIn(
                'provider_id',
                Review::visible()
                    ->whereNotIn('id', ModerasiKonten::hiddenIds('review'))
                    ->select('reviewed_user_id')
                    ->groupBy('reviewed_user_id')
                    ->havingRaw('AVG(rating) >= ?', [$minRating])
            ))
            ->when($minRating !== null && !$hasReviewSchema, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($sort === 'termurah', fn ($query) => $query->orderBy('harga'))
            ->when($sort === 'termahal', fn ($query) => $query->orderByDesc('harga'))
            ->when($sort === 'rating' && $hasReviewSchema, fn ($query) => $query->orderByDesc(
                Review::visible()
                    ->whereNotIn('id', ModerasiKonten::hiddenIds('review'))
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

        $reviewStats = $hasReviewSchema
            ? Review::visible()
                ->whereNotIn('id', ModerasiKonten::hiddenIds('review'))
                ->whereIn('reviewed_user_id', $paginator->getCollection()->pluck('provider_id')->unique())
                ->selectRaw('reviewed_user_id, AVG(rating) as average_rating, COUNT(*) as review_count')
                ->groupBy('reviewed_user_id')
                ->get()
                ->keyBy('reviewed_user_id')
            : collect();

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
            'ratingUnavailable' => !$hasReviewSchema && (
                $request->query('rating_min') !== null || $sort === 'rating'
            ),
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

        foreach (self::KEYWORDS as $keyword => $slug) {
            if (Str::contains($name, $keyword)) {
                return $slug;
            }
        }

        return null;
    }

    /** Foto contoh kategori untuk thumbnail jasa (dipakai juga form request PBI-10) */
    public static function imageFor(?string $categoryName): string
    {
        return self::IMAGES[(new self)->groupOf($categoryName)] ?? 'jasa-ppt.jpg';
    }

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
}
