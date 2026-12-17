<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Beranda pengguna memakai data asli (PBI Tim Integrasi Bersama). */
class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email, string $name): User
    {
        return User::create(['name' => $name, 'email' => $email, 'password' => 'password123', 'student_verification_status' => 'verified']);
    }

    #[Test]
    public function pengguna_baru_melihat_angka_nol_dan_keadaan_kosong(): void
    {
        $response = $this->actingAs($this->user('baru@student.test', 'Baru'))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada aktivitas pesanan')
            ->assertDontSee('Rp1.240.000');

        $this->assertSame('0', $response->viewData('modes')['penyedia'][0][2]);
        $this->assertSame('–', $response->viewData('modes')['penyedia'][3][2]);
    }

    #[Test]
    public function ringkasan_dan_aktivitas_dihitung_dari_pesanan_dan_pembayaran_sendiri(): void
    {
        $provider = $this->user('penyedia@student.test', 'Nadia');
        $seeker = $this->user('pencari@student.test', 'Fathir');
        $category = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $service = Service::create([
            'provider_id' => $provider->id, 'category_id' => $category->id, 'judul' => 'Desain Poster',
            'deskripsi' => 'Poster.', 'harga' => 25000, 'durasi' => '1 hari', 'status' => 'aktif',
        ]);
        $request = ServiceRequest::create([
            'seeker_id' => $seeker->id, 'service_id' => $service->id, 'kebutuhan' => 'Poster acara.',
            'tanggal' => now()->addDay()->toDateString(), 'status' => ServiceRequest::ACCEPTED,
        ]);
        $order = Order::create([
            'request_id' => $request->id, 'seeker_id' => $seeker->id, 'service_id' => $service->id,
            'harga_final' => 20000, 'status' => Order::DIKERJAKAN,
        ]);
        Payment::create([
            'order_id' => $order->id, 'payer_id' => $seeker->id, 'payee_id' => $provider->id,
            'amount' => 20000, 'status' => Payment::STATUS_LUNAS, 'confirmed_at' => now(),
        ]);

        $response = $this->actingAs($provider)->get(route('dashboard'))->assertOk()->assertSee('Desain Poster')->assertSee('Fathir');
        $cards = $response->viewData('modes')['penyedia'];

        $this->assertSame(['1', '1', 'Rp20.000'], [$cards[0][2], $cards[1][2], $cards[2][2]]);
        $this->assertSame('0', $response->viewData('modes')['pencari'][0][2]);
        $this->assertSame('Dikerjakan', $response->viewData('orders')->first()['status']);
    }
}
