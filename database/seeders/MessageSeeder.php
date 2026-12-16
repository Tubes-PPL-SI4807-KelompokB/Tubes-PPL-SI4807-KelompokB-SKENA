<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $orders = Order::with(['service', 'seeker'])->take(3)->get();

        if ($orders->isEmpty()) {
            $this->command?->warn('[MessageSeeder] Belum ada pesanan – jalankan OrderSeeder terlebih dahulu.');
            return;
        }

        $count = 0;

        foreach ($orders as $order) {
            if (Message::where('order_id', $order->id)->exists()) {
                continue;
            }

            $seekerId   = $order->seeker_id;
            $providerId = $order->service?->provider_id;

            if (!$seekerId || !$providerId) {
                continue;
            }

            $baseTime = Carbon::now()->subDay();

            $samples = [
                [$seekerId,   'Halo Kak, aku sudah bayar pesanannya. Detail kebutuhannya sudah aku tulis ya.', 0],
                [$providerId, 'Halo, sudah aku terima. Akan segera aku cek dan mulai kerjakan hari ini.', 15],
                [$seekerId,   'Kalau bisa warna utamanya biru kampus, ya Kak.', 120],
                [$providerId, 'Siap, aku kirim drafnya malam ini.', 135],
            ];

            foreach ($samples as [$senderId, $text, $offsetMinutes]) {
                $timestamp = $baseTime->copy()->addMinutes($offsetMinutes);
                $msg = Message::create([
                    'order_id'  => $order->id,
                    'sender_id' => $senderId,
                    'message'   => $text,
                    'read_at'   => $offsetMinutes < 130 ? $timestamp->copy()->addMinutes(5) : null,
                ]);
                $msg->timestamps = false;
                $msg->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();
                $count++;
            }
        }

        $this->command?->info("[MessageSeeder] {$count} pesan percakapan di-seed.");
    }
}
