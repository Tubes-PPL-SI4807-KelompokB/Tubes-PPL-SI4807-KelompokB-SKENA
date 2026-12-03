<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * PBI-16 Manajemen Review dan Rating — ulasan contoh untuk pesanan yang sudah Selesai.
 * Pesanan dibuat OrderSeeder (PBI-11), jadi jalankan berurutan:
 *   php artisan db:seed --class=ServiceRequestSeeder
 *   php artisan db:seed --class=OrderSeeder
 *   php artisan db:seed --class=ReviewSeeder
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $orders = Order::with('service:id,provider_id')
            ->where('status', Order::SELESAI)
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            $this->command?->warn('[ReviewSeeder] Belum ada pesanan Selesai – jalankan OrderSeeder dulu.');
            return;
        }

        $samples = [
            [5, 'Hasilnya rapi dan sesuai permintaan. Revisi cepat, komunikasinya juga enak.'],
            [4, 'Bagus dan tepat waktu. Ada sedikit detail yang perlu dirapikan, tapi cepat diperbaiki.'],
            [5, 'Sangat membantu, pasti pesan lagi.'],
        ];

        foreach ($orders as $i => $order) {
            [$rating, $comment] = $samples[$i % count($samples)];

            Review::updateOrCreate(
                ['order_id' => $order->id, 'reviewer_id' => $order->seeker_id],
                [
                    'reviewed_user_id' => $order->service->provider_id,
                    'rating'           => $rating,
                    'comment'          => $comment,
                    'status'           => Review::TAMPIL,
                ],
            );
        }
    }
}
