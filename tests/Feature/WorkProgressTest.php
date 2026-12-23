<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * WorkProgressTest – PBI-14 Manajemen Status Pengerjaan.
 */
class WorkProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private User $outsider;
    private Order $paidOrder;
    private Order $unpaidOrder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = User::create([
            'name' => 'Nadia Salsabila',
            'email' => 'provider@student.telkomuniversity.ac.id',
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);

        $this->seeker = User::create([
            'name' => 'Rara Anindya',
            'email' => 'seeker@student.telkomuniversity.ac.id',
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);

        $this->outsider = User::create([
            'name' => 'Pengguna Lain',
            'email' => 'outsider@student.telkomuniversity.ac.id',
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);

        $category = ServiceCategory::create([
            'nama_kategori' => 'Desain',
            'deskripsi' => 'Layanan desain',
        ]);

        $service = Service::create([
            'provider_id' => $this->provider->id,
            'category_id' => $category->id,
            'judul' => 'Desain PPT Presentasi Sidang',
            'deskripsi' => 'Jasa desain presentasi profesional.',
            'harga' => 20000,
            'durasi' => '2 hari',
            'status' => 'aktif',
        ]);

        $reqPaid = ServiceRequest::create([
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'kebutuhan' => 'Desain 15 slide sidang.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'status' => ServiceRequest::ACCEPTED,
        ]);

        $this->paidOrder = Order::create([
            'request_id' => $reqPaid->id,
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'harga_final' => 20000,
            'status' => Order::DIKERJAKAN,
        ]);

        Payment::create([
            'order_id' => $this->paidOrder->id,
            'payer_id' => $this->seeker->id,
            'payee_id' => $this->provider->id,
            'amount' => 20000,
            'status' => Payment::STATUS_LUNAS,
            'confirmed_at' => now(),
        ]);

        $reqUnpaid = ServiceRequest::create([
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'kebutuhan' => 'Pesanan belum lunas.',
            'tanggal' => now()->addDays(5)->toDateString(),
            'status' => ServiceRequest::ACCEPTED,
        ]);

        $this->unpaidOrder = Order::create([
            'request_id' => $reqUnpaid->id,
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'harga_final' => 20000,
            'status' => Order::DIKERJAKAN,
        ]);

        Payment::create([
            'order_id' => $this->unpaidOrder->id,
            'payer_id' => $this->seeker->id,
            'payee_id' => $this->provider->id,
            'amount' => 20000,
            'status' => Payment::STATUS_MENUNGGU_KONFIRMASI,
        ]);
    }

    #[Test]
    public function penyedia_dapat_melihat_daftar_pengerjaan_pesanan_lunas(): void
    {
        $response = $this->actingAs($this->provider)
            ->get(route('work-progress.index', ['role' => 'penyedia']));

        $response->assertOk();
        $response->assertSee($this->paidOrder->code);
        $response->assertDontSee($this->unpaidOrder->code);
    }

    #[Test]
    public function pencari_dapat_memantau_status_pengerjaan_secara_read_only(): void
    {
        $response = $this->actingAs($this->seeker)
            ->get(route('work-progress.show', $this->paidOrder->id));

        $response->assertOk();
        $response->assertSee('Pantau progres, lalu tinjau hasilnya');
        $response->assertDontSee('PERBARUI STATUS');
    }

    #[Test]
    public function penyedia_dapat_memperbarui_status_dan_mengirim_notifikasi_ke_pencari(): void
    {
        $response = $this->actingAs($this->provider)
            ->patch(route('work-progress.update', $this->paidOrder->id), [
                'status' => WorkProgress::STATUS_DIKERJAKAN,
                'description' => 'Separuh slide sudah dikerjakan.',
            ]);

        $response->assertRedirect(route('work-progress.show', $this->paidOrder->id));

        $this->assertDatabaseHas('work_progress', [
            'order_id' => $this->paidOrder->id,
            'updated_by' => $this->provider->id,
            'status' => WorkProgress::STATUS_DIKERJAKAN,
            'description' => 'Separuh slide sudah dikerjakan.',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->paidOrder->id,
            'status' => Order::DIKERJAKAN,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->seeker->id,
            'type' => 'work_progress',
        ]);
    }

    #[Test]
    public function pencari_tidak_dapat_memperbarui_status_pengerjaan(): void
    {
        $response = $this->actingAs($this->seeker)
            ->patch(route('work-progress.update', $this->paidOrder->id), [
                'status' => WorkProgress::STATUS_SELESAI,
                'description' => 'Coba ubah sendiri.',
            ]);

        $response->assertForbidden();
    }

    #[Test]
    public function pengguna_lain_tidak_dapat_mengakses_detail_atau_memperbarui_status(): void
    {
        $this->actingAs($this->outsider)
            ->get(route('work-progress.show', $this->paidOrder->id))
            ->assertForbidden();

        $this->actingAs($this->outsider)
            ->patch(route('work-progress.update', $this->paidOrder->id), [
                'status' => WorkProgress::STATUS_DIKERJAKAN,
            ])
            ->assertForbidden();
    }

    #[Test]
    public function status_pengerjaan_tidak_dapat_diperbarui_jika_pembayaran_belum_lunas(): void
    {
        $this->actingAs($this->provider)
            ->patch(route('work-progress.update', $this->unpaidOrder->id), [
                'status' => WorkProgress::STATUS_DIKERJAKAN,
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function penyedia_dapat_mengubah_dan_menghapus_catatan_progres(): void
    {
        $progress = WorkProgress::create([
            'order_id' => $this->paidOrder->id,
            'updated_by' => $this->provider->id,
            'title' => 'Dikerjakan',
            'description' => 'Catatan awal.',
            'status' => WorkProgress::STATUS_DIKERJAKAN,
        ]);

        $this->actingAs($this->provider)
            ->patch(route('work-progress.notes.update', $progress->id), [
                'description' => 'Catatan diperbarui.',
            ])
            ->assertRedirect(route('work-progress.show', $this->paidOrder->id));

        $this->assertDatabaseHas('work_progress', [
            'id' => $progress->id,
            'description' => 'Catatan diperbarui.',
        ]);

        $this->actingAs($this->provider)
            ->delete(route('work-progress.notes.destroy', $progress->id))
            ->assertRedirect(route('work-progress.show', $this->paidOrder->id));

        $this->assertDatabaseMissing('work_progress', [
            'id' => $progress->id,
        ]);
    }

    #[Test]
    public function penyedia_dapat_membuka_status_pengerjaan_dari_menu_dan_detail_pesanan(): void
    {
        $this->actingAs($this->provider)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('work-progress.index'), false);

        $this->actingAs($this->provider)->get(route('orders.show', $this->paidOrder))
            ->assertOk()
            ->assertSee(route('work-progress.show', $this->paidOrder->id), false)
            ->assertSee('Perbarui Status Pengerjaan');

        $this->actingAs($this->seeker)->get(route('orders.show', $this->paidOrder))
            ->assertOk()
            ->assertSee('Pantau Status Pengerjaan');

        $this->actingAs($this->provider)->get(route('orders.show', $this->unpaidOrder))
            ->assertOk()
            ->assertDontSee(route('work-progress.show', $this->unpaidOrder->id), false);
    }
}
