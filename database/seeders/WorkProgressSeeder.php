<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Models\WorkProgress;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class WorkProgressSeeder extends Seeder
{
    public function run(): void
    {
        $paidOrders = Order::with(['service', 'payment'])
            ->whereHas('payment', fn ($q) => $q->where('status', Payment::STATUS_LUNAS))
            ->get();

        if ($paidOrders->isEmpty()) {
            $this->command?->warn('[WorkProgressSeeder] Belum ada pesanan berstatus pembayaran Lunas – jalankan OrderSeeder & PaymentSeeder dulu.');
            return;
        }

        $count = 0;

        foreach ($paidOrders as $order) {
            if (WorkProgress::where('order_id', $order->id)->exists()) {
                continue;
            }

            $providerId = $order->service?->provider_id ?? 1;
            $baseTime   = Carbon::now()->subDays(2);

            $entries = [
                [
                    'status'      => WorkProgress::STATUS_MENUNGGU,
                    'description' => 'Pembayaran Lunas, pesanan masuk antrean.',
                    'offsetHours' => 0,
                ],
                [
                    'status'      => WorkProgress::STATUS_DIKERJAKAN,
                    'description' => 'Mulai mengerjakan pesanan sesuai kebutuhan.',
                    'offsetHours' => 4,
                ],
            ];

            if ($order->status === Order::REVISI || $order->status === Order::SELESAI) {
                $entries[] = [
                    'status'      => WorkProgress::STATUS_REVISI,
                    'description' => 'Penyesuaian revisi sesuai masukan pencari jasa.',
                    'offsetHours' => 16,
                ];
            }

            if ($order->status === Order::SELESAI) {
                $entries[] = [
                    'status'      => WorkProgress::STATUS_SELESAI,
                    'description' => 'Pekerjaan selesai dan hasil akhir sudah dikirim.',
                    'offsetHours' => 24,
                ];
            }

            foreach ($entries as $entry) {
                $timestamp = $baseTime->copy()->addHours($entry['offsetHours']);
                $progress = WorkProgress::create([
                    'order_id'     => $order->id,
                    'updated_by'   => $providerId,
                    'title'        => WorkProgress::LABELS[$entry['status']],
                    'description'  => $entry['description'],
                    'status'       => $entry['status'],
                    'completed_at' => $entry['status'] === WorkProgress::STATUS_SELESAI ? $timestamp : null,
                ]);
                $progress->timestamps = false;
                $progress->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();
                $count++;
            }
        }

        $this->command?->info("[WorkProgressSeeder] {$count} riwayat status pengerjaan di-seed.");
    }
}
