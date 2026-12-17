<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\ModerasiKonten;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * ServiceDetailController – FR-26 Detail Jasa
 * PIC: Rizal
 *
 * Hanya MEMBACA data jasa, portofolio, ulasan, dan favorit.
 */
class ServiceDetailController extends Controller
{
    public function show(Request $request, int $service)
    {
        // active(): jasa nonaktif atau disembunyikan moderasi tidak bisa dibuka publik.
        $service = Service::active()
            ->with(['provider:id,name,major', 'category:id,nama_kategori'])
            ->findOrFail($service);

        $portfolios = $service->portfolios()
            ->visible()
            ->whereNotIn('id', ModerasiKonten::hiddenIds('portfolio'))
            ->latest()
            ->take(6)
            ->get();

        $reviews = Review::visible()
            ->whereNotIn('id', ModerasiKonten::hiddenIds('review'))
            ->whereHas('order', fn ($order) => $order->where('service_id', $service->id));

        $user = $request->user();

        return view('services.show', [
            'service' => $service,
            'portfolios' => $portfolios,
            'reviewCount' => (clone $reviews)->count(),
            'average' => (clone $reviews)->avg('rating'),
            'reviews' => $reviews->with('reviewer:id,name')->latest()->take(5)->get(),
            'favoriteId' => $user ? Favorite::where('user_id', $user->id)->where('service_id', $service->id)->value('id') : null,
            'isOwner' => $user?->id === $service->provider_id,
        ]);
    }
}
