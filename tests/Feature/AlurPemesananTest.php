<?php

namespace Tests\Feature;

use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WorkProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Uji alur pemesanan dari ujung ke ujung lewat rute asli:
 * request (PBI-10) → pesanan (PBI-11) → negosiasi (PBI-12) → voucher (PBI-09)
 * → pembayaran (PBI-13) → status pengerjaan & tinjau hasil (PBI-14) → ulasan (PBI-16).
 * Setiap langkah juga memastikan halaman terkait tetap bisa dibuka kedua pihak.
 */
class AlurPemesananTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $make = fn (string $key, string $name) => User::create([
            'name' => $name,
            'email' => $key . '@student.telkomuniversity.ac.id',
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);

        $this->provider = $make('penyedia', 'Nadia Salsabila');
        $this->seeker   = $make('pencari', 'Fathir Rahman');

        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Desain']);

        $this->service = Service::create([
            'provider_id' => $this->provider->id,
            'category_id' => $category->id,
            'judul' => 'Desain PPT Sidang',
            'deskripsi' => 'Desain presentasi sidang.',
            'harga' => 100000,
            'durasi' => '2 hari',
            'maks_revisi' => 1,
            'status' => 'aktif',
        ]);
    }

    private function proof(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%bukti transfer\n");
    }

    private function pages(Order $order): void
    {
        foreach ([$this->seeker, $this->provider] as $who) {
            $this->actingAs($who)->get(route('orders.index'))->assertOk();
            $this->actingAs($who)->get(route('orders.show', $order))->assertOk();
            $this->actingAs($who)->get(route('messages.index', ['order_id' => $order->id]))->assertOk();
            $this->actingAs($who)->get(route('negotiations.dashboard'))->assertOk();
            $this->actingAs($who)->get(route('payments.index'))->assertOk();
        }
        $this->actingAs($this->seeker)->get(route('requests.index'))->assertOk();
    }

    #[Test]
    public function alur_lengkap_dari_request_sampai_ulasan(): void
    {
        // 1. Pencari mengajukan request.
        $this->actingAs($this->seeker)->post(route('requests.store'), [
            'service_id' => $this->service->id,
            'kebutuhan' => 'Desain 15 slide untuk sidang skripsi.',
            'tanggal' => now()->addDays(5)->toDateString(),
        ])->assertRedirect(route('requests.index'));

        $req = ServiceRequest::firstOrFail();
        $this->assertSame(ServiceRequest::PENDING, $req->status);

        // 2. Penyedia menerima → pesanan dibuat.
        $this->actingAs($this->provider)->post(route('requests.accept', $req->id))->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(Order::DIKERJAKAN, $order->status);
        $this->assertSame(1, $order->maks_revisi);
        $this->pages($order);

        // Request yang diterima menampilkan tombol bayar.
        $this->actingAs($this->seeker)->get(route('requests.index'))->assertSee('Bayar Sekarang');

        // 3. Pencari memasang voucher 10% lalu menawar harga; penyedia menyetujui.
        Voucher::create([
            'code' => 'HEMAT10', 'type' => Voucher::TYPE_PERCENT, 'value' => 10,
            'start_date' => now()->subDay()->toDateString(), 'end_date' => now()->addMonth()->toDateString(),
            'quota' => 10, 'used_count' => 0, 'is_active' => true,
        ]);
        $this->actingAs($this->seeker)->patch(route('orders.update', $order), [
            'kode_voucher' => 'HEMAT10', 'aksi' => 'terapkan',
        ])->assertRedirect(route('orders.show', $order));
        $this->assertSame(10000, $order->fresh()->voucher_discount);

        $this->actingAs($this->seeker)->post(route('orders.negotiations.store', $order), [
            'harga_tawar' => 80000, 'catatan' => 'Budget mahasiswa.',
        ])->assertRedirect();
        $offer = Negotiation::firstOrFail();
        $this->actingAs($this->provider)->patch(route('negotiations.update', $offer), ['action' => 'accept'])->assertRedirect();

        $order->refresh();
        $this->assertSame(80000, $order->harga_jasa);
        // Potongan 10% harus mengikuti harga baru: 8.000, total 72.000.
        $this->assertSame(8000, $order->voucher_discount, 'Potongan voucher persen tidak dihitung ulang setelah negosiasi.');
        $this->assertSame(72000, $order->final_price);
        $this->pages($order);

        // 4. Pencari mengunggah bukti; penyedia menolak; pencari unggah ulang; penyedia konfirmasi.
        $this->actingAs($this->seeker)->get(route('payments.create', ['order_id' => $order->id]))->assertOk();
        $this->actingAs($this->seeker)->post(route('payments.store'), [
            'order_id' => $order->id, 'proof' => $this->proof(),
        ])->assertRedirect(route('payments.index'));
        $payment = Payment::firstOrFail();
        $this->assertSame(72000, (int) $payment->amount);
        $this->assertSame(Payment::STATUS_MENUNGGU_KONFIRMASI, $payment->status);

        // Selama menunggu konfirmasi, pengerjaan belum bisa diperbarui.
        $this->actingAs($this->provider)->post(route('work-progress.deliver', $order), [
            'description' => 'Hasil awal.',
        ])->assertStatus(422);

        $this->actingAs($this->provider)->patch(route('payments.update', $payment), [
            'action' => 'reject', 'rejection_note' => 'Nominal kurang.',
        ])->assertRedirect();
        $this->assertSame(Payment::STATUS_DITOLAK, $payment->fresh()->status);
        $this->actingAs($this->seeker)->get(route('requests.index'))->assertSee('Unggah Ulang Bukti');

        $this->actingAs($this->seeker)->post(route('payments.store'), [
            'order_id' => $order->id, 'proof' => $this->proof(),
        ])->assertRedirect();
        $this->actingAs($this->provider)->patch(route('payments.update', $payment), ['action' => 'confirm'])->assertRedirect();
        $this->assertSame(Payment::STATUS_LUNAS, $payment->fresh()->status);
        $this->actingAs($this->seeker)->get(route('requests.index'))->assertDontSee('Bayar Sekarang');
        $this->pages($order);

        // Setelah lunas, harga tidak bisa dinegosiasi ulang dan voucher tidak bisa diubah.
        $blocked = $this->actingAs($this->seeker)->post(route('orders.negotiations.store', $order), ['harga_tawar' => 50000]);
        $this->assertContains($blocked->status(), [403, 422]);
        $this->assertSame(1, Negotiation::count());
        $this->actingAs($this->seeker)->patch(route('orders.update', $order), ['kode_voucher' => '', 'aksi' => 'terapkan'])->assertForbidden();

        // 5. Pengerjaan → kirim hasil → revisi → kirim ulang → setujui.
        $this->actingAs($this->provider)->patch(route('work-progress.update', $order), [
            'status' => WorkProgress::STATUS_DIKERJAKAN, 'note' => 'Mulai mengerjakan.',
        ])->assertRedirect();
        foreach ([$this->seeker, $this->provider] as $who) {
            $this->actingAs($who)->get(route('work-progress.index'))->assertOk();
            $this->actingAs($who)->get(route('work-progress.show', $order))->assertOk();
        }

        $this->actingAs($this->provider)->post(route('work-progress.deliver', $order), [
            'description' => 'Draf pertama sudah jadi.',
            'file' => UploadedFile::fake()->createWithContent('hasil.pdf', "%PDF-1.4\nhasil\n"),
        ])->assertRedirect();
        $this->actingAs($this->seeker)->get(route('orders.show', $order))->assertSee('Tinjau Hasil Pekerjaan');

        $this->actingAs($this->seeker)->post(route('work-progress.revision', $order), [
            'reason' => 'Tolong ganti warna latar menjadi biru.',
        ])->assertRedirect();
        $this->assertSame(Order::REVISI, $order->fresh()->status);

        // Batas revisi 1 sudah terpakai: kirim ulang lalu minta revisi lagi harus ditolak.
        $this->actingAs($this->provider)->post(route('work-progress.deliver', $order), [
            'description' => 'Sudah diganti biru.',
        ])->assertRedirect();
        $this->actingAs($this->seeker)->post(route('work-progress.revision', $order), [
            'reason' => 'Ganti lagi menjadi hijau ya.',
        ])->assertSessionHasErrors('reason');

        // Ulasan belum boleh sebelum selesai.
        $this->actingAs($this->seeker)->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 5])->assertNotFound();

        $this->actingAs($this->seeker)->post(route('work-progress.approve', $order))->assertRedirect();
        $this->assertSame(Order::SELESAI, $order->fresh()->status);
        $this->pages($order);

        // 6. Ulasan.
        $this->actingAs($this->seeker)->post(route('reviews.store'), [
            'order_id' => $order->id, 'rating' => 5, 'comment' => 'Cepat dan rapi.',
        ])->assertRedirect(route('reviews.index'));
        $this->assertSame(1, Review::count());
        $this->actingAs($this->seeker)->get(route('reviews.index'))->assertOk();
        $this->actingAs($this->provider)->get(route('reviews.index', ['tab' => 'diterima']))->assertOk();
        $this->get(route('services.show', $this->service))->assertOk();
    }

    private function acceptedOrder(): Order
    {
        $req = ServiceRequest::create([
            'seeker_id' => $this->seeker->id,
            'service_id' => $this->service->id,
            'kebutuhan' => 'Desain 10 slide.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'status' => ServiceRequest::PENDING,
        ]);
        $this->actingAs($this->provider)->post(route('requests.accept', $req->id));

        return Order::firstOrFail();
    }

    #[Test]
    public function pembayaran_ditahan_selama_ada_penawaran_harga_yang_menunggu(): void
    {
        $order = $this->acceptedOrder();
        $this->actingAs($this->seeker)->post(route('orders.negotiations.store', $order), ['harga_tawar' => 70000]);
        $offer = Negotiation::firstOrFail();

        $this->actingAs($this->seeker)->get(route('payments.create', ['order_id' => $order->id]))
            ->assertRedirect(route('negotiations.show', $offer))
            ->assertSessionHas('error');
        $this->actingAs($this->seeker)->post(route('payments.store'), ['order_id' => $order->id, 'proof' => $this->proof()])
            ->assertRedirect(route('negotiations.show', $offer));
        $this->assertSame(0, Payment::count());

        // Setelah penawaran disepakati, pembayaran memakai harga baru.
        $this->actingAs($this->provider)->patch(route('negotiations.update', $offer), ['action' => 'accept']);
        $this->actingAs($this->seeker)->get(route('payments.create', ['order_id' => $order->id]))->assertOk();
        $this->actingAs($this->seeker)->post(route('payments.store'), ['order_id' => $order->id, 'proof' => $this->proof()]);
        $this->assertSame(70000, (int) Payment::firstOrFail()->amount);
    }

    #[Test]
    public function bukti_lama_dihapus_saat_bukti_diunggah_ulang(): void
    {
        $order = $this->acceptedOrder();
        $this->actingAs($this->seeker)->post(route('payments.store'), ['order_id' => $order->id, 'proof' => $this->proof()]);
        $first = Payment::firstOrFail()->proof_path;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->provider)->patch(route('payments.update', Payment::first()), ['action' => 'reject']);
        $this->actingAs($this->seeker)->post(route('payments.store'), ['order_id' => $order->id, 'proof' => $this->proof()]);

        $second = Payment::firstOrFail()->proof_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }
}
