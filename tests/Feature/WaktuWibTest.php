<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Waktu tersimpan dalam UTC dan harus tampil dalam WIB (UTC+7). */
class WaktuWibTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
        $this->provider = User::where('email', 'earliyanza@student.telkomuniversity.ac.id')->firstOrFail();
    }

    #[Test]
    public function pesanan_masuk_menampilkan_jam_dan_tanggal_wib(): void
    {
        // 18.30 UTC sudah berganti hari di Jakarta.
        ServiceRequest::where('status', ServiceRequest::PENDING)->update(['created_at' => '2026-12-27 18:30:00']);

        $this->actingAs($this->provider)->get(route('orders.index', ['peran' => 'penyedia']))
            ->assertOk()
            ->assertSee('28 Des 2026, 01.30 WIB')
            ->assertDontSee('18.30 WIB');
    }

    #[Test]
    public function daftar_dan_detail_pembayaran_menampilkan_jam_wib(): void
    {
        $payment = Payment::where('status', Payment::STATUS_LUNAS)->firstOrFail();
        $payment->update([
            'proof_uploaded_at' => Carbon::parse('2026-12-27 10:28:00', 'UTC'),
            'confirmed_at'      => Carbon::parse('2026-12-27 11:05:00', 'UTC'),
        ]);

        $this->actingAs($this->provider)->get(route('payments.index'))
            ->assertOk()->assertSee('27 Des 2026, 17.28 WIB');
        $this->actingAs($this->provider)->get(route('payments.show', $payment))
            ->assertOk()->assertDontSee('10.28 WIB')->assertDontSee('11.05 WIB');
    }

    #[Test]
    public function detail_negosiasi_menampilkan_jam_wib(): void
    {
        $order = Order::whereHas('negotiations')->firstOrFail();
        $order->forceFill(['created_at' => '2026-12-27 10:28:00'])->save();

        $this->actingAs($this->provider)->get(route('negotiations.show', $order->negotiations()->firstOrFail()))
            ->assertOk()->assertSee('27 Des 2026, 17:28');
    }
}
