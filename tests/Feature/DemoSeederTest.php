<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\WorkProgress;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function seeder_demo_mengisi_seluruh_alur_transaksi(): void
    {
        $this->seed(DemoSeeder::class);

        foreach ([ServiceRequest::class, Order::class, Payment::class, WorkProgress::class, Message::class, Review::class, Negotiation::class] as $model) {
            $this->assertGreaterThan(0, $model::count(), "{$model} masih kosong.");
        }

        // Penawaran yang masih berjalan hanya ada pada pesanan yang belum dibayar.
        $this->assertSame(0, Order::whereHas('payment')
            ->whereHas('negotiations', fn ($q) => $q->where('status', Negotiation::STATUS_PENDING))->count());
    }

    #[Test]
    public function seeder_demo_tidak_menambah_data_bila_sudah_ada_pesanan(): void
    {
        $this->seed(DemoSeeder::class);
        $orders = Order::count();

        $this->seed(DemoSeeder::class);

        $this->assertSame($orders, Order::count());
    }

    #[Test]
    public function seeder_bawaan_tetap_tanpa_transaksi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Order::count());
        $this->assertSame(0, ServiceRequest::count());
    }
}
