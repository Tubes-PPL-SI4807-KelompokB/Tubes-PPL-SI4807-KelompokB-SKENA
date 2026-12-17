<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\ModerasiKonten;
use App\Models\Review;
use App\Models\Service;
use App\Services\UserDashboard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * DashboardController – FR-04
 * Dashboard Pengguna (Pencari Jasa & Penyedia Jasa)
 *
 * Ringkasan dan aktivitas pesanan dibaca lewat App\Services\UserDashboard.
 */
class DashboardController extends Controller
{
    public function index()
    {
        // Beranda adalah halaman awal untuk semua pengunjung; $user null untuk tamu.
        $user = Auth::user();

        // Admin yang membuka beranda diarahkan ke dashboard admin
        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Mode awal: penyedia untuk akun freelancer, pencari untuk lainnya.
        $initialMode = $user?->isFreelancer() ? 'penyedia' : 'pencari';

        $dashboard = $user ? new UserDashboard($user) : null;
        $modes = $dashboard?->modes() ?? [];

        // Rekomendasi jasa: 8 jasa aktif terbaru dari tabel services (PBI-04)
        $images = ['desain' => 'jasa-ppt.jpg', 'tutor' => 'jasa-tutor-koding.jpg', 'video' => 'jasa-video.jpg',
                   'web' => 'jasa-web.jpg', 'data' => 'jasa-olah-data.jpg', 'office' => 'jasa-olah-data.jpg', 'foto' => 'jasa-ppt.jpg'];
        $services = Service::active()
            ->with(['provider:id,name', 'category:id,nama_kategori'])
            ->when($user, fn ($q) => $q->where('provider_id', '!=', $user->id))
            ->latest()
            ->take(8)
            ->get();

        $ratings = Review::visible()
            ->whereIn('reviewed_user_id', $services->pluck('provider_id'))
            ->whereNotIn('id', ModerasiKonten::hiddenIds('review'))
            ->selectRaw('reviewed_user_id, AVG(rating) as average')
            ->groupBy('reviewed_user_id')
            ->pluck('average', 'reviewed_user_id');

        $favorites = $user
            ? Favorite::where('user_id', $user->id)->pluck('id', 'service_id')
            : collect();

        $services = $services
            ->map(function (Service $s) use ($images, $ratings, $favorites) {
                $catName = $s->category?->nama_kategori ?? 'Lainnya';
                $img = collect($images)->first(fn ($file, $key) => Str::contains(Str::lower($catName), $key), 'jasa-ppt.jpg');

                return [
                    $s->created_at?->gt(now()->subDays(14)) ? 'BARU' : 'JASA',
                    Str::before($catName, ' &'),
                    isset($ratings[$s->provider_id]) ? number_format((float) $ratings[$s->provider_id], 1) : null,
                    $s->judul,
                    $s->provider?->name ?? 'Penyedia SKENA',
                    $s->formatted_harga,
                    $img,
                    route('requests.create', ['service_id' => $s->id]),
                    $s->id,
                    $favorites[$s->id] ?? null,
                ];
            })
            ->all();

        $orders = $dashboard?->activities() ?? collect();

        $features = [
            ['sell', 'Harga Terjangkau', 'Sesuai kantong mahasiswa'],
            ['receipt', 'Pembayaran Tercatat', 'Setiap transaksi terekam'],
            ['handshake', 'Negosiasi Harga', 'Sepakati harga bersama'],
            ['star', 'Ulasan & Rating', 'Pilih dari yang terpercaya'],
        ];

        // Chip kategori memakai slug filter yang sama dengan halaman Jelajahi (FR-25).
        $categories = ['' => 'Semua'] + SearchController::CATEGORIES;

        return view('dashboard.index', compact('user', 'initialMode', 'modes', 'services', 'orders', 'features', 'categories'));
    }
}
