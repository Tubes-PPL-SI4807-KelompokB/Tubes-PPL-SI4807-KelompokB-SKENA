<?php

namespace Database\Seeders;

use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Seeder;

/**
 * NegotiationSeeder – PBI-12 Manajemen Negosiasi Harga.
 * Contoh riwayat tawar-menawar pada pesanan yang masih berjalan dan belum dibayar:
 * pencari menawar lebih rendah (ditolak), lalu penyedia memberi tawaran balik (menunggu).
 * Butuh data pesanan: jalankan ServiceRequestSeeder & OrderSeeder dulu.
 */
class NegotiationSeeder extends Seeder
{
    public function run(): void
    {
        $orders = Order::with(['service', 'payment'])
            ->whereIn('status', [Order::DIKERJAKAN, Order::REVISI])
            ->whereDoesntHave('negotiations')
            ->where(fn ($q) => $q->whereDoesntHave('payment')
                ->orWhereHas('payment', fn ($p) => $p->whereIn('status', [
                    Payment::STATUS_MENUNGGU_PEMBAYARAN,
                    Payment::STATUS_DITOLAK,
                ])))
            ->take(2)
            ->get();

        if ($orders->isEmpty()) {
            $this->command?->warn('[NegotiationSeeder] Belum ada pesanan berjalan yang belum dibayar – jalankan ServiceRequestSeeder & OrderSeeder dulu.');

            return;
        }

        foreach ($orders as $order) {
            $price = $order->harga_jasa;
            $start = now()->subHours(6);

            $order->negotiations()->create([
                'pengaju_id'  => $order->seeker_id,
                'harga_tawar' => round($price * 0.8, -3),
                'catatan'     => 'Apakah harganya bisa sedikit lebih rendah? Anggaran saya terbatas.',
                'status'      => Negotiation::STATUS_REJECTED,
            ])->forceFill(['created_at' => $start, 'updated_at' => $start->copy()->addHour()])->save();

            $order->negotiations()->create([
                'pengaju_id'  => $order->service->provider_id,
                'harga_tawar' => round($price * 0.9, -3),
                'catatan'     => 'Saya bisa turunkan sedikit, revisi tetap termasuk.',
                'status'      => Negotiation::STATUS_PENDING,
            ])->forceFill(['created_at' => $start->copy()->addHours(2), 'updated_at' => $start->copy()->addHours(2)])->save();
        }

        $this->command?->info('[NegotiationSeeder] ' . ($orders->count() * 2) . ' penawaran contoh dibuat.');
    }
}
