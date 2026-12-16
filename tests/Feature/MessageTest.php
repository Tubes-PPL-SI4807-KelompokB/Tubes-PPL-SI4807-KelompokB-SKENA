<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * MessageTest – PBI-15 Manajemen Chat/Komunikasi.
 */
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private User $outsider;
    private Order $order;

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
            'name' => 'Fathir Rahman',
            'email' => 'seeker@student.telkomuniversity.ac.id',
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);

        $this->outsider = User::create([
            'name' => 'Pengguna Luar',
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
            'deskripsi' => 'Jasa desain presentasi.',
            'harga' => 20000,
            'durasi' => '2 hari',
            'status' => 'aktif',
        ]);

        $req = ServiceRequest::create([
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'kebutuhan' => 'Desain 15 slide sidang.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'status' => ServiceRequest::ACCEPTED,
        ]);

        $this->order = Order::create([
            'request_id' => $req->id,
            'seeker_id' => $this->seeker->id,
            'service_id' => $service->id,
            'harga_final' => 20000,
            'status' => Order::DIKERJAKAN,
        ]);
    }

    #[Test]
    public function pihak_terkait_dapat_melihat_percakapan_dan_pesan_ditandai_terbaca(): void
    {
        $msg = Message::create([
            'order_id' => $this->order->id,
            'sender_id' => $this->seeker->id,
            'message' => 'Halo Kak Nadia, slide-nya aku kirim ya.',
        ]);

        $response = $this->actingAs($this->provider)
            ->get(route('messages.index', ['order_id' => $this->order->id]));

        $response->assertOk();
        $response->assertSee('Halo Kak Nadia, slide-nya aku kirim ya.');

        $this->assertNotNull($msg->fresh()->read_at);
    }

    #[Test]
    public function pihak_terkait_dapat_mengirim_pesan_dan_memicu_notifikasi(): void
    {
        $response = $this->actingAs($this->seeker)
            ->post(route('messages.store'), [
                'order_id' => $this->order->id,
                'message' => 'Kalau bisa warna utamanya biru kampus, ya Kak.',
            ]);

        $response->assertRedirect(route('messages.index', ['order_id' => $this->order->id]));

        $this->assertDatabaseHas('messages', [
            'order_id' => $this->order->id,
            'sender_id' => $this->seeker->id,
            'message' => 'Kalau bisa warna utamanya biru kampus, ya Kak.',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->provider->id,
            'type' => 'message',
        ]);
    }

    #[Test]
    public function pengguna_luar_tidak_dapat_mengirim_pesan_ke_pesanan_orang_lain(): void
    {
        $this->actingAs($this->outsider)
            ->post(route('messages.store'), [
                'order_id' => $this->order->id,
                'message' => 'Pesan ilegal.',
            ])
            ->assertForbidden();
    }

    #[Test]
    public function pengirim_dapat_mengubah_pesan_miliknya(): void
    {
        $msg = Message::create([
            'order_id' => $this->order->id,
            'sender_id' => $this->seeker->id,
            'message' => 'Warna biru kampus.',
        ]);

        $this->actingAs($this->seeker)
            ->patch(route('messages.update', $msg->id), [
                'message' => 'Warna biru navy kampus.',
            ])
            ->assertRedirect(route('messages.index', ['order_id' => $this->order->id]));

        $updated = $msg->fresh();
        $this->assertSame('Warna biru navy kampus.', $updated->message);
        $this->assertNotNull($updated->edited_at);
    }

    #[Test]
    public function pengirim_dapat_menghapus_pesan_miliknya(): void
    {
        $msg = Message::create([
            'order_id' => $this->order->id,
            'sender_id' => $this->seeker->id,
            'message' => 'Pesan yang akan dihapus.',
        ]);

        $this->actingAs($this->seeker)
            ->delete(route('messages.destroy', $msg->id))
            ->assertRedirect(route('messages.index', ['order_id' => $this->order->id]));

        $deleted = $msg->fresh();
        $this->assertSame('Pesan yang akan dihapus.', $deleted->message);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertSame('Pesan dihapus', $deleted->displayText());
    }

    #[Test]
    public function pengguna_lain_tidak_dapat_mengubah_atau_menghapus_pesan_orang_lain(): void
    {
        $msg = Message::create([
            'order_id' => $this->order->id,
            'sender_id' => $this->seeker->id,
            'message' => 'Pesan asli.',
        ]);

        $this->actingAs($this->provider)
            ->patch(route('messages.update', $msg->id), [
                'message' => 'Diubah pihak lain.',
            ])
            ->assertForbidden();

        $this->actingAs($this->provider)
            ->delete(route('messages.destroy', $msg->id))
            ->assertForbidden();
    }
}
