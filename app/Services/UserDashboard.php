<?php

namespace App\Services;

use App\Models\ModerasiKonten;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Ringkasan dan aktivitas pesanan di beranda pengguna (PBI Tim "Integrasi Bersama").
 * Hanya MEMBACA data modul lain; tidak menulis ke tabel mana pun.
 */
class UserDashboard
{
    private const TZ = 'Asia/Jakarta';

    private const FEED_SIZE = 4;

    public function __construct(private User $user) {}

    /** Kartu ringkasan per mode: [label, ikon, nilai, keterangan]. */
    public function modes(): array
    {
        return [
            'pencari' => [
                $this->activeCard($this->orders('pencari'), $this->pendingCount('pencari'), 'request menunggu konfirmasi penyedia'),
                ...$this->paymentCards('payer_id', 'TOTAL PENGELUARAN'),
                $this->givenReviewCard(),
            ],
            'penyedia' => [
                $this->activeCard($this->orders('penyedia'), $this->pendingCount('penyedia'), 'request baru menunggu jawabanmu'),
                ...$this->paymentCards('payee_id', 'TOTAL PENDAPATAN'),
                $this->ratingCard(),
            ],
        ];
    }

    /** Pesanan dan request yang masih menunggu, dari kedua peran, terbaru dulu. */
    public function activities(): Collection
    {
        $orders = Order::with(['service.provider:id,name', 'seeker:id,name'])
            ->where(fn (Builder $q) => $q->where('seeker_id', $this->user->id)
                ->orWhereHas('service', fn ($s) => $s->where('provider_id', $this->user->id)))
            ->latest('updated_at')->take(self::FEED_SIZE)->get()
            ->map(fn (Order $order) => $this->orderRow($order));

        $requests = ServiceRequest::with(['service.provider:id,name', 'seeker:id,name'])
            ->where('status', ServiceRequest::PENDING)
            ->where(fn (Builder $q) => $q->where('seeker_id', $this->user->id)
                ->orWhereHas('service', fn ($s) => $s->where('provider_id', $this->user->id)))
            ->latest('updated_at')->take(self::FEED_SIZE)->get()
            ->map(fn (ServiceRequest $request) => $this->requestRow($request));

        return $orders->concat($requests)->sortByDesc('at')->take(self::FEED_SIZE)->values();
    }

    private function orders(string $mode): Builder
    {
        return $mode === 'penyedia'
            ? Order::query()->asProvider($this->user->id)
            : Order::query()->asSeeker($this->user->id);
    }

    private function pendingCount(string $mode): int
    {
        $query = ServiceRequest::where('status', ServiceRequest::PENDING);

        return $mode === 'penyedia'
            ? $query->whereHas('service', fn ($s) => $s->where('provider_id', $this->user->id))->count()
            : $query->where('seeker_id', $this->user->id)->count();
    }

    private function activeCard(Builder $orders, int $pending, string $pendingText): array
    {
        $active = $orders->whereIn('status', [Order::DIKERJAKAN, Order::REVISI])->count();

        return ['PESANAN AKTIF', 'receipt_long', (string) $active, $pending ? "{$pending} {$pendingText}" : 'Tidak ada request yang menunggu'];
    }

    /** Jumlah dan nilai transaksi; sama seperti dashboard transaksi, hanya pembayaran Lunas. */
    private function paymentCards(string $column, string $amountLabel): array
    {
        $paid = Payment::where($column, $this->user->id)
            ->where('status', Payment::STATUS_LUNAS)
            ->get(['amount', 'confirmed_at', 'created_at']);
        $dates = $paid->map(fn (Payment $p) => $p->confirmed_at ?? $p->created_at);
        $monthStart = now(self::TZ)->startOfMonth();
        $thisMonth = $paid->filter(fn (Payment $p) => ($p->confirmed_at ?? $p->created_at)->gte($monthStart))->sum('amount');
        $since = $dates->min()?->copy()->timezone(self::TZ)->locale('id')->translatedFormat('M Y');

        return [
            ['TOTAL TRANSAKSI', 'swap_horiz', (string) $paid->count(), $since ? "Sejak {$since}" : 'Belum ada transaksi lunas'],
            [$amountLabel, 'account_balance_wallet', $this->rupiah($paid->sum('amount')), 'Bulan ini '.$this->rupiah($thisMonth)],
        ];
    }

    /** Ulasan hanya ditulis pencari, jadi mode pencari menampilkan ulasan yang ia berikan. */
    private function givenReviewCard(): array
    {
        $given = Review::where('reviewer_id', $this->user->id)->count();
        $waiting = Order::query()->asSeeker($this->user->id)->where('status', Order::SELESAI)->doesntHave('review')->count();

        return ['ULASAN DIBERIKAN', 'star', (string) $given, $waiting ? "{$waiting} pesanan menunggu ulasanmu" : 'Semua pesanan selesai sudah diulas'];
    }

    private function ratingCard(): array
    {
        $reviews = Review::visible()->where('reviewed_user_id', $this->user->id)
            ->whereNotIn('id', ModerasiKonten::hiddenIds('review'));
        $count = (clone $reviews)->count();
        $value = $count ? number_format((float) $reviews->avg('rating'), 1) : '–';

        return ['RATING RATA-RATA', 'star', $value, $count ? "Dari {$count} ulasan pencari" : 'Belum ada ulasan'];
    }

    private function orderRow(Order $order): array
    {
        return $this->row($order, [
            'icon' => 'assignment',
            'price' => $order->final_price,
            'status' => $order->status_label,
            'url' => route('orders.show', $order),
        ]);
    }

    private function requestRow(ServiceRequest $request): array
    {
        return $this->row($request, [
            'icon' => 'hourglass_top',
            'price' => (int) $request->service?->harga,
            'status' => 'Menunggu',
            'url' => route('requests.index'),
        ]);
    }

    private function row(Order|ServiceRequest $item, array $detail): array
    {
        $isSeeker = (int) $item->seeker_id === (int) $this->user->id;
        $counterpart = $isSeeker ? $item->service?->provider?->name : $item->seeker?->name;
        $date = $item->updated_at->copy()->timezone(self::TZ)->locale('id')->translatedFormat('d M Y');

        return [
            'at' => $item->updated_at,
            'title' => $item->service?->judul ?? 'Jasa',
            'meta' => implode(' · ', [$counterpart ?? 'Pengguna', $date, $this->rupiah($detail['price'])]),
        ] + $detail;
    }

    private function rupiah(int|float $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
