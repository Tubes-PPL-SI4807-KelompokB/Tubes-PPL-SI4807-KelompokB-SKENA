<?php

namespace Tests\Feature;

use App\Models\Negotiation;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * NegotiationTest – PBI-12 Manajemen Negosiasi Harga.
 */
class NegotiationTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private User $outsider;
    private Order $order;
    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = $this->student('Nadia Salsabila', 'provider');
        $this->seeker   = $this->student('Rara Anindya', 'seeker');
        $this->outsider = $this->student('Pengguna Lain', 'outsider');

        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Layanan desain']);

        $service = Service::create([
            'provider_id' => $this->provider->id,
            'category_id' => $category->id,
            'judul'       => 'Desain PPT Presentasi Sidang',
            'deskripsi'   => 'Jasa desain presentasi profesional.',
            'harga'       => 20000,
            'durasi'      => '2 hari',
            'status'      => 'aktif',
        ]);

        $request = ServiceRequest::create([
            'seeker_id'  => $this->seeker->id,
            'service_id' => $service->id,
            'kebutuhan'  => 'Desain 15 slide sidang.',
            'tanggal'    => now()->addDays(3)->toDateString(),
            'status'     => ServiceRequest::ACCEPTED,
        ]);

        $this->order = Order::create([
            'request_id'  => $request->id,
            'seeker_id'   => $this->seeker->id,
            'service_id'  => $service->id,
            'harga_final' => 20000,
            'status'      => Order::DIKERJAKAN,
        ]);

        $this->payment = Payment::create([
            'order_id' => $this->order->id,
            'payer_id' => $this->seeker->id,
            'payee_id' => $this->provider->id,
            'amount'   => 20000,
            'status'   => Payment::STATUS_MENUNGGU_PEMBAYARAN,
        ]);
    }

    private function student(string $name, string $slug, string $verification = 'verified'): User
    {
        return User::create([
            'name'                        => $name,
            'email'                       => "{$slug}@student.telkomuniversity.ac.id",
            'password'                    => 'password123',
            'email_verified_at'           => now(),
            'student_verification_status' => $verification,
        ]);
    }

    private function offer(User $by, int $price, string $status = Negotiation::STATUS_PENDING): Negotiation
    {
        return $this->order->negotiations()->create([
            'pengaju_id'  => $by->id,
            'harga_tawar' => $price,
            'status'      => $status,
        ]);
    }

    #[Test]
    public function pencari_dapat_mengajukan_penawaran_dan_penyedia_mendapat_notifikasi(): void
    {
        $this->actingAs($this->seeker)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 17000, 'catatan' => 'Boleh kurang?'])
            ->assertRedirect();

        $this->assertDatabaseHas('negotiations', [
            'order_id'   => $this->order->id,
            'pengaju_id' => $this->seeker->id,
            'status'     => Negotiation::STATUS_PENDING,
            'catatan'    => 'Boleh kurang?',
        ]);
        $this->assertTrue(Notification::where('user_id', $this->provider->id)->where('type', 'negosiasi_baru')->exists());
    }

    #[Test]
    public function harga_tawar_wajib_angka_positif(): void
    {
        $this->actingAs($this->seeker)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 0])
            ->assertSessionHasErrors('harga_tawar');

        $this->assertSame(0, Negotiation::count());
    }

    #[Test]
    public function pengguna_di_luar_pesanan_tidak_dapat_menawar_atau_melihat_negosiasi(): void
    {
        $this->actingAs($this->outsider)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 15000])
            ->assertForbidden();

        $this->actingAs($this->outsider)
            ->get(route('orders.negotiations.index', $this->order))
            ->assertForbidden();
    }

    #[Test]
    public function satu_pihak_hanya_boleh_punya_satu_penawaran_aktif(): void
    {
        $this->offer($this->seeker, 17000);

        $this->actingAs($this->seeker)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 16000])
            ->assertStatus(422);

        $this->assertSame(1, Negotiation::count());
    }

    #[Test]
    public function penyedia_menyetujui_penawaran_lalu_harga_pesanan_dan_tagihan_ikut_berubah(): void
    {
        $seekerOffer  = $this->offer($this->seeker, 17000);
        $counterOffer = $this->offer($this->provider, 19000);

        $this->actingAs($this->provider)
            ->patch(route('negotiations.update', $seekerOffer), ['action' => 'accept'])
            ->assertRedirect(route('negotiations.show', $seekerOffer));

        $this->assertSame(Negotiation::STATUS_ACCEPTED, $seekerOffer->fresh()->status);
        $this->assertSame(Negotiation::STATUS_WITHDRAWN, $counterOffer->fresh()->status);
        $this->assertSame(17000, $this->order->fresh()->harga_jasa);
        // Diselaraskan oleh listener PBI-13, bukan ditulis langsung oleh modul negosiasi.
        $this->assertSame(17000, (int) $this->payment->fresh()->amount);
        $this->assertTrue(Notification::where('user_id', $this->seeker->id)->where('type', 'negosiasi_disepakati')->exists());
    }

    #[Test]
    public function tagihan_yang_buktinya_ditolak_juga_mengikuti_harga_kesepakatan(): void
    {
        $this->payment->update(['status' => Payment::STATUS_DITOLAK]);
        $offer = $this->offer($this->seeker, 15000);

        $this->actingAs($this->provider)
            ->patch(route('negotiations.update', $offer), ['action' => 'accept'])
            ->assertRedirect();

        $this->assertSame(15000, (int) $this->payment->fresh()->amount);
    }

    #[Test]
    public function pengaju_tidak_dapat_menyetujui_penawarannya_sendiri(): void
    {
        $offer = $this->offer($this->seeker, 17000);

        $this->actingAs($this->seeker)
            ->patch(route('negotiations.update', $offer), ['action' => 'accept'])
            ->assertForbidden();

        $this->assertSame(Negotiation::STATUS_PENDING, $offer->fresh()->status);
        $this->assertSame(20000, $this->order->fresh()->harga_jasa);
    }

    #[Test]
    public function penolakan_tidak_mengubah_harga_pesanan(): void
    {
        $offer = $this->offer($this->seeker, 12000);

        $this->actingAs($this->provider)
            ->patch(route('negotiations.update', $offer), ['action' => 'reject'])
            ->assertRedirect();

        $this->assertSame(Negotiation::STATUS_REJECTED, $offer->fresh()->status);
        $this->assertSame(20000, $this->order->fresh()->harga_jasa);
        $this->assertSame(20000, (int) $this->payment->fresh()->amount);
    }

    #[Test]
    public function pengaju_dapat_mengubah_dan_menarik_penawaran_sendiri(): void
    {
        $offer = $this->offer($this->seeker, 17000);

        $this->actingAs($this->seeker)
            ->put(route('negotiations.update', $offer), ['action' => 'edit', 'harga_tawar' => 18000])
            ->assertRedirect();
        $this->assertSame('18000.00', $offer->fresh()->harga_tawar);

        $this->actingAs($this->seeker)
            ->delete(route('negotiations.destroy', $offer))
            ->assertRedirect();
        $this->assertSame(Negotiation::STATUS_WITHDRAWN, $offer->fresh()->status);
        $this->assertDatabaseHas('negotiations', ['id' => $offer->id]); // riwayat tidak dihapus permanen
    }

    #[Test]
    public function negosiasi_ditutup_setelah_pembayaran_diproses(): void
    {
        $this->payment->update(['status' => Payment::STATUS_LUNAS, 'confirmed_at' => now()]);

        $this->actingAs($this->seeker)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 15000])
            ->assertStatus(422);
    }

    #[Test]
    public function mahasiswa_belum_terverifikasi_tidak_dapat_menawar(): void
    {
        $this->seeker->update(['student_verification_status' => 'pending']);

        $this->actingAs($this->seeker)
            ->post(route('orders.negotiations.store', $this->order), ['harga_tawar' => 15000])
            ->assertRedirect();

        $this->assertSame(0, Negotiation::count());
    }

    #[Test]
    public function dashboard_negosiasi_hanya_menampilkan_pesanan_milik_pengguna(): void
    {
        $this->offer($this->seeker, 17000);

        $this->actingAs($this->seeker)
            ->get(route('negotiations.dashboard', ['peran' => 'pencari']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1);

        $this->actingAs($this->outsider)
            ->get(route('negotiations.dashboard', ['peran' => 'pencari']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 0);
    }
}
