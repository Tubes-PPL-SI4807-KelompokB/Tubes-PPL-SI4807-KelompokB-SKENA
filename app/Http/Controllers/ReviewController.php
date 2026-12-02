<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ReviewController – PBI-16
 * PIC: Aprilia
 */
class ReviewController extends Controller
{
    /** PBI-16 – daftar */
    public function index()
    {
        $myReviews = Review::with(['order.service', 'reviewedUser'])
            ->where('reviewer_id', Auth::id())
            ->latest()
            ->get();

        $receivedReviews = Review::with(['reviewer', 'order.service'])
            ->where('reviewed_user_id', Auth::id())
            ->where('status', 'published')
            ->latest()
            ->get();

        $averageRating = $receivedReviews->avg('rating') ?? 0;

        $ratingCounts = [];

        for ($i = 5; $i >= 1; $i--) {
            $ratingCounts[$i] = $receivedReviews
                ->where('rating', $i)
                ->count();
        }

        $completedOrders = Order::with('service')
            ->where('seeker_id', Auth::id())
            ->whereIn('status', ['completed', 'selesai', 'Selesai'])
            ->doesntHave('review')
            ->get();

        return view('reviews.index', compact(
            'myReviews',
            'receivedReviews',
            'averageRating',
            'ratingCounts',
            'completedOrders'
        ));
    }

    /** PBI-16 – form tambah */
    public function create()
    {
        $completedOrders = Order::with('service')
            ->where('seeker_id', Auth::id())
            ->whereIn('status', ['completed', 'selesai', 'Selesai'])
            ->doesntHave('review')
            ->get();

        return view('reviews.create', compact('completedOrders'));
    }

    /** PBI-16 – simpan */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $order = Order::with('service')
            ->where('id', $validated['order_id'])
            ->where('seeker_id', Auth::id())
            ->whereIn('status', ['completed', 'selesai', 'Selesai'])
            ->firstOrFail();

        if ($order->review()->exists()) {
            return back()->with('error', 'Pesanan sudah memiliki ulasan.');
        }

        // Asumsi kolom pemilik jasa pada tabel services adalah user_id.
        $reviewedUserId = $order->service->user_id;

        Review::create([
            'order_id' => $order->id,
            'reviewer_id' => Auth::id(),
            'reviewed_user_id' => $reviewedUserId,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'status' => 'published',
        ]);

        return redirect()->route('reviews.index')
            ->with('success', 'Ulasan berhasil ditambahkan.');
    }

    /** PBI-16 – detail */
    public function show($id)
    {
        $review = Review::with([
            'order.service',
            'reviewer',
            'reviewedUser'
        ])->findOrFail($id);

        abort_unless(
            $review->reviewer_id == Auth::id() ||
            $review->reviewed_user_id == Auth::id(),
            403
        );

        return view('reviews.show', compact('review'));
    }

    /** PBI-16 – form edit */
    public function edit($id)
    {
        $review = Review::where('reviewer_id', Auth::id())
            ->findOrFail($id);

        return view('reviews.edit', compact('review'));
    }

    /** PBI-16 – update */
    public function update(Request $request, $id)
    {
        $review = Review::where('reviewer_id', Auth::id())
            ->findOrFail($id);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $review->update($validated);

        return redirect()->route('reviews.index')
            ->with('success', 'Ulasan berhasil diperbarui.');
    }

    /** PBI-16 – hapus */
    public function destroy($id)
    {
        $review = Review::where('reviewer_id', Auth::id())
            ->findOrFail($id);

        $review->delete();

        return redirect()->route('reviews.index')
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}
}
