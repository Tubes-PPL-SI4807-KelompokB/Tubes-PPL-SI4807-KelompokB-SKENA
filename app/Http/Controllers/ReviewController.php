<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Order;
use App\Models\Review;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * ReviewController – PBI-16 Manajemen Review dan Rating (FR-22)
 * PIC: Aprilia
 *
 * Sesuai Claude Design "PBI-16 Ulasan":
 * p16-1 Ulasan Saya (pesanan menunggu ulasan + ulasan yang ditulis),
 * p16-2 modal beri/ubah ulasan, p16-3 Ulasan Diterima (rata-rata, sebaran bintang)
 * dan modal konfirmasi hapus. Rating 1–5 hanya untuk pesanan berstatus Selesai.
 */
class ReviewController extends Controller
{
    public const TABS = ['saya' => 'Ulasan Saya', 'diterima' => 'Ulasan Diterima'];

    public function __construct(private NotificationService $notifier) {}

    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $tab    = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'saya';
        $stars  = in_array((int) $request->query('bintang'), range(1, 5), true) ? (int) $request->query('bintang') : null;

        $data = ['tab' => $tab, 'stars' => $stars];

        if ($tab === 'saya') {
            $data['pendingOrders'] = Order::with(['service:id,judul,provider_id', 'service.provider:id,name'])
                ->where('seeker_id', $userId)
                ->where('status', Order::SELESAI)
                ->doesntHave('review')
                ->latest('updated_at')
                ->get();

            $data['reviews'] = Review::with(['order:id,service_id', 'order.service:id,judul', 'reviewedUser:id,name'])
                ->where('reviewer_id', $userId)
                ->when($stars, fn ($q) => $q->where('rating', $stars))
                ->latest()
                ->paginate(9)
                ->withQueryString();
        } else {
            $received = Review::visible()->where('reviewed_user_id', $userId);

            $counts = (clone $received)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
            $data['ratingCounts']  = collect(range(5, 1))->mapWithKeys(fn ($r) => [$r => (int) ($counts[$r] ?? 0)]);
            $data['receivedTotal'] = $data['ratingCounts']->sum();
            $data['average']       = $data['receivedTotal']
                ? round($data['ratingCounts']->map(fn ($n, $r) => $n * $r)->sum() / $data['receivedTotal'], 1)
                : 0.0;
            $data['completedOrders'] = Order::where('status', Order::SELESAI)
                ->whereHas('service', fn ($q) => $q->where('provider_id', $userId))
                ->count();

            $data['reviews'] = (clone $received)
                ->with(['reviewer:id,name', 'order:id,service_id', 'order.service:id,judul'])
                ->when($stars, fn ($q) => $q->where('rating', $stars))
                ->latest()
                ->paginate(9)
                ->withQueryString();
        }

        return view('reviews.index', $data);
    }

    public function store(ReviewRequest $request)
    {
        $order = Order::with('service:id,judul,provider_id')
            ->whereKey($request->validated('order_id'))
            ->where('seeker_id', $request->user()->id)
            ->where('status', Order::SELESAI)
            ->firstOrFail();

        if ($order->review()->exists()) {
            return back()->with('error', 'Pesanan ini sudah kamu ulas. Ubah ulasan yang ada bila ingin memperbaruinya.');
        }

        $review = Review::create([
            'order_id'         => $order->id,
            'reviewer_id'      => $request->user()->id,
            'reviewed_user_id' => $order->service->provider_id,
            'rating'           => $request->validated('rating'),
            'comment'          => $request->validated('comment'),
            'status'           => Review::TAMPIL,
        ]);

        // PBI-17: beri tahu penyedia jasa bahwa ada ulasan baru.
        $this->notifier->send(
            $review->reviewed_user_id,
            'review',
            'Ulasan baru untuk jasamu',
            "{$request->user()->name} memberi {$review->rating} bintang untuk \"{$order->service->judul}\".",
            ['review_id' => $review->id],
        );

        return redirect()->route('reviews.index')->with('success', 'Ulasan berhasil dikirim');
    }

    public function update(ReviewRequest $request, Review $review)
    {
        Gate::authorize('update', $review);

        $review->update($request->safe()->only(['rating', 'comment']));

        return redirect()->route('reviews.index', array_filter(['bintang' => $request->query('bintang')]))
            ->with('success', 'Ulasan berhasil diperbarui');
    }

    public function destroy(Review $review)
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return redirect()->route('reviews.index')->with('success', 'Ulasan berhasil dihapus');
    }
}
