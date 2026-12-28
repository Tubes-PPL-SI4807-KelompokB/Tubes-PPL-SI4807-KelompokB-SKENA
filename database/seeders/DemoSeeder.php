<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ServiceRequest;
use Illuminate\Database\Seeder;

/**
 * Data lengkap untuk demo: seed bawaan ditambah contoh transaksi dari request sampai ulasan.
 *   php artisan migrate:fresh --seeder=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::exists()) {
            $this->command?->warn('[DemoSeeder] Sudah ada pesanan di database, data demo tidak ditambahkan. Pakai database kosong agar data asli tidak tercampur.');

            return;
        }

        $this->call([
            DatabaseSeeder::class,
            ServiceRequestSeeder::class,  // PBI-10
            OrderSeeder::class,           // PBI-11
            PaymentSeeder::class,         // PBI-13
            WorkProgressSeeder::class,    // PBI-14
            MessageSeeder::class,         // PBI-15
            ReviewSeeder::class,          // PBI-16
            NotificationSeeder::class,    // PBI-17
        ]);

        // PaymentSeeder mengisi semua pesanan, sedangkan negosiasi hanya berlaku sebelum dibayar.
        $this->acceptPendingRequest();
        $this->call(NegotiationSeeder::class); // PBI-12
    }

    /** Terima satu request menunggu agar ada pesanan yang belum dibayar. */
    private function acceptPendingRequest(): void
    {
        $request = ServiceRequest::with('service')
            ->where('status', ServiceRequest::PENDING)
            ->orderBy('id')
            ->first();

        if (! $request) {
            return;
        }

        $request->update(['status' => ServiceRequest::ACCEPTED]);

        Order::create([
            'request_id'  => $request->id,
            'seeker_id'   => $request->seeker_id,
            'service_id'  => $request->service_id,
            'harga_final' => $request->service->harga,
            'maks_revisi' => $request->service->maks_revisi,
            'catatan'     => $request->catatan,
            'status'      => Order::DIKERJAKAN,
        ]);
    }
}
