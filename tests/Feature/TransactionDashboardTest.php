<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TransactionDashboardTest – FR-04 Dashboard Transaksi dan Penghasilan
 */
class TransactionDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private Service $service;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(12, 0));

        $this->provider = $this->makeUser('penyedia', 'Earliyanza');
        $this->seeker = $this->makeUser('pencari', 'Rara Aulia');
        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Desain PPT']);
        $this->service = Service::create([
            'provider_id' => $this->provider->id, 'category_id' => $category->id, 'judul' => 'Desain PPT Sidang',
            'deskripsi' => 'Maksimal 15 slide.', 'harga' => 40000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);
    }

    private function makeUser(string $key, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "{$key}@student.telkomuniversity.ac.id", 'password' => 'password123',
            'email_verified_at' => now(), 'student_verification_status' => 'verified',
        ]);
    }

    private function pay(int $amount, int $daysAgo, string $status = Payment::STATUS_LUNAS, string $orderStatus = Order::SELESAI): Payment
    {
        $this->n++;
        $request = ServiceRequest::create([
            'seeker_id' => $this->seeker->id, 'service_id' => $this->service->id,
            'kebutuhan' => "Pesanan {$this->n}", 'tanggal' => now()->toDateString(), 'status' => 'diterima',
        ]);
        $order = Order::create([
            'request_id' => $request->id, 'seeker_id' => $this->seeker->id, 'service_id' => $this->service->id,
            'harga_final' => $amount, 'status' => $orderStatus,
        ]);
        $at = now()->subDays($daysAgo);

        $payment = Payment::create([
            'order_id' => $order->id, 'payer_id' => $this->seeker->id, 'payee_id' => $this->provider->id,
            'amount' => $amount, 'status' => $status, 'confirmed_at' => $status === Payment::STATUS_LUNAS ? $at : null,
        ]);
        $payment->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

        return $payment;
    }

    #[Test]
    public function guest_is_redirected_to_login(): void
    {
        $this->get(route('transactions.index'))->assertRedirect(route('login'));
    }

    #[Test]
    public function empty_state_when_no_transactions(): void
    {
        $this->actingAs($this->provider)->get(route('transactions.index', ['mode' => 'penyedia']))
            ->assertOk()
            ->assertSee('Dashboard Penghasilan')
            ->assertSee('Belum ada transaksi')
            ->assertSee('Belum ada data untuk 30 hari terakhir');
    }

    #[Test]
    public function provider_totals_count_only_paid_transactions_in_period(): void
    {
        $this->pay(40000, 1);
        $this->pay(60000, 10);
        $this->pay(25000, 2, Payment::STATUS_MENUNGGU_KONFIRMASI);
        $this->pay(90000, 45); // di luar 30 hari, masuk pembanding

        $this->actingAs($this->provider)->get(route('transactions.index', ['mode' => 'penyedia', 'periode' => '30h']))
            ->assertOk()
            ->assertSee('Rp100.000')               // total Lunas 30 hari
            ->assertSee('Rp50.000')                // rata-rata 100.000 / 2
            ->assertSee('Naik 11% dari 30 hari sebelumnya')
            ->assertSee('1 transaksi minggu ini')
            ->assertSee('Menunggu')                // riwayat ikut menampilkan yang belum Lunas
            ->assertSee('Rara Aulia');
    }

    #[Test]
    public function seeker_mode_shows_spending(): void
    {
        $this->pay(40000, 3);

        $this->actingAs($this->seeker)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Dashboard Pengeluaran')
            ->assertSee('TOTAL PENGELUARAN')
            ->assertSee('Rp40.000')
            ->assertSee('Earliyanza');
    }

    #[Test]
    public function user_only_sees_own_transactions(): void
    {
        $this->pay(40000, 3);
        $other = $this->makeUser('lain', 'Pengguna Lain');

        $this->actingAs($other)->get(route('transactions.index', ['mode' => 'penyedia']))
            ->assertSee('Belum ada transaksi')
            ->assertDontSee('Rara Aulia');
    }

    #[Test]
    public function seven_day_period_excludes_older_payments(): void
    {
        $this->pay(40000, 2);
        $this->pay(60000, 10);

        $this->actingAs($this->provider)->get(route('transactions.index', ['mode' => 'penyedia', 'periode' => '7h']))
            ->assertSee('Rp40.000')
            ->assertDontSee('Rp100.000');
    }

    #[Test]
    public function cancelled_order_shown_as_cancelled(): void
    {
        $this->pay(40000, 2, Payment::STATUS_MENUNGGU_PEMBAYARAN, Order::DIBATALKAN);

        $this->actingAs($this->provider)->get(route('transactions.index', ['mode' => 'penyedia']))
            ->assertSee('Dibatalkan');
    }

    #[Test]
    public function csv_export_contains_rows_and_escapes_formulas(): void
    {
        $this->pay(40000, 2);
        $this->service->update(['judul' => '=HYPERLINK("x")']);

        $response = $this->actingAs($this->provider)->get(route('transactions.export', ['mode' => 'penyedia']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Tanggal,"Kode Pesanan",Jasa,Pencari,Nominal,Status', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('"Rara Aulia",40000,Lunas', $csv);
    }

    #[Test]
    public function invalid_filters_fall_back_to_defaults(): void
    {
        $this->actingAs($this->provider)->get(route('transactions.index', ['mode' => 'x', 'periode' => 'y']))
            ->assertOk()
            ->assertSee('30 hari terakhir');
    }
}
