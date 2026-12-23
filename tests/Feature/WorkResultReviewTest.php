<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-14: penyedia mengirim hasil, pencari menyetujui atau meminta revisi
 * sesuai batas revisi yang ditetapkan penyedia di jasanya (PBI-04).
 */
class WorkResultReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $seeker;
    private User $outsider;
    private Service $service;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(WorkProgress::ATTACHMENT_DISK);

        [$this->provider, $this->seeker, $this->outsider] = collect(['penyedia', 'pencari', 'lain'])
            ->map(fn ($n) => User::create([
                'name'                        => ucfirst($n),
                'email'                       => "{$n}@student.telkomuniversity.ac.id",
                'password'                    => 'password123',
                'email_verified_at'           => now(),
                'student_verification_status' => 'verified',
            ]))->all();

        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Desain']);

        $this->service = Service::create([
            'provider_id' => $this->provider->id,
            'category_id' => $category->id,
            'judul'       => 'Desain PPT Sidang',
            'deskripsi'   => 'Desain presentasi.',
            'harga'       => 20000,
            'durasi'      => '2 hari',
            'maks_revisi' => 1,
            'status'      => 'aktif',
        ]);

        $request = ServiceRequest::create([
            'seeker_id'  => $this->seeker->id,
            'service_id' => $this->service->id,
            'kebutuhan'  => 'Desain 15 slide.',
            'tanggal'    => now()->addDays(3)->toDateString(),
            'status'     => ServiceRequest::PENDING,
        ]);

        // Diterima lewat alur asli agar batas revisi tersalin ke pesanan.
        $this->actingAs($this->provider)->post(route('requests.accept', $request->id));
        $this->order = Order::where('request_id', $request->id)->firstOrFail();

        Payment::create([
            'order_id'     => $this->order->id,
            'payer_id'     => $this->seeker->id,
            'payee_id'     => $this->provider->id,
            'amount'       => 20000,
            'status'       => Payment::STATUS_LUNAS,
            'confirmed_at' => now(),
        ]);
    }

    private function deliver(array $data = [])
    {
        return $this->actingAs($this->provider)->post(route('work-progress.deliver', $this->order->id), $data + [
            'description' => 'Final 15 slide sudah jadi.',
            'file'        => UploadedFile::fake()->create('slide.pdf', 300, 'application/pdf'),
        ]);
    }

    #[Test]
    public function batas_revisi_jasa_disalin_ke_pesanan_saat_request_diterima(): void
    {
        $this->assertSame(1, $this->order->maks_revisi);

        // Mengubah batas di jasa tidak mengubah pesanan berjalan.
        $this->service->update(['maks_revisi' => 5]);
        $this->assertSame(1, WorkProgress::revisionLimit($this->order->fresh()));
    }

    #[Test]
    public function penyedia_mengirim_hasil_dan_pesanan_menunggu_persetujuan(): void
    {
        $this->deliver()->assertRedirect(route('work-progress.show', $this->order->id));

        $progress = WorkProgress::where('order_id', $this->order->id)->latest('id')->first();
        $this->assertSame(WorkProgress::STATUS_DIKIRIM, $progress->status);
        Storage::disk(WorkProgress::ATTACHMENT_DISK)->assertExists($progress->attachment_path);

        // Belum selesai sebelum pencari menyetujui.
        $this->assertSame(Order::DIKERJAKAN, $this->order->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->seeker->id, 'type' => 'work_progress']);

        // Penyedia tidak bisa mengubah status atau mengirim ulang selama ditinjau.
        $this->actingAs($this->provider)
            ->patch(route('work-progress.update', $this->order->id), ['status' => WorkProgress::STATUS_DIKERJAKAN])
            ->assertStatus(422);
        $this->deliver()->assertStatus(422);
    }

    #[Test]
    public function penyedia_tidak_bisa_menandai_selesai_sendiri(): void
    {
        $this->actingAs($this->provider)
            ->patch(route('work-progress.update', $this->order->id), ['status' => WorkProgress::STATUS_SELESAI])
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::DIKERJAKAN, $this->order->fresh()->status);
    }

    #[Test]
    public function pencari_menyetujui_hasil_dan_pesanan_selesai(): void
    {
        $this->deliver();

        $this->actingAs($this->seeker)
            ->post(route('work-progress.approve', $this->order->id))
            ->assertRedirect(route('work-progress.show', $this->order->id));

        $this->assertSame(Order::SELESAI, $this->order->fresh()->status);
        $this->assertDatabaseHas('work_progress', [
            'order_id'   => $this->order->id,
            'updated_by' => $this->seeker->id,
            'status'     => WorkProgress::STATUS_SELESAI,
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->provider->id, 'title' => 'Hasil pekerjaan disetujui']);

        // Setelah selesai tidak bisa minta revisi lagi.
        $this->actingAs($this->seeker)
            ->post(route('work-progress.revision', $this->order->id), ['reason' => 'Masih ada yang kurang pas.'])
            ->assertStatus(422);
    }

    #[Test]
    public function pencari_meminta_revisi_sampai_batasnya_habis(): void
    {
        $this->deliver();

        $this->actingAs($this->seeker)
            ->post(route('work-progress.revision', $this->order->id), ['reason' => 'Ganti warna slide 3 jadi biru.'])
            ->assertRedirect(route('work-progress.show', $this->order->id));

        $this->assertSame(Order::REVISI, $this->order->fresh()->status);
        $this->assertSame(1, WorkProgress::revisionsUsed($this->order));
        $this->assertDatabaseHas('notifications', ['user_id' => $this->provider->id, 'title' => 'Revisi diminta']);

        // Penyedia mengerjakan revisi lalu mengirim hasil lagi.
        $this->actingAs($this->provider)
            ->patch(route('work-progress.update', $this->order->id), ['status' => WorkProgress::STATUS_DIKERJAKAN])
            ->assertRedirect();
        $this->deliver(['description' => 'Revisi warna sudah diterapkan.']);

        // Batas revisi (1) sudah habis.
        $this->actingAs($this->seeker)
            ->from(route('work-progress.show', $this->order->id))
            ->post(route('work-progress.revision', $this->order->id), ['reason' => 'Mau ganti font juga ya.'])
            ->assertSessionHasErrors('reason');
        $this->assertSame(1, WorkProgress::revisionsUsed($this->order));

        $this->actingAs($this->seeker)
            ->get(route('work-progress.show', $this->order->id))
            ->assertOk()
            ->assertSee('Batas revisi (1 kali) sudah habis')
            ->assertDontSee('Kirim Permintaan Revisi');
    }

    #[Test]
    public function revisi_wajib_menjelaskan_alasannya(): void
    {
        $this->deliver();

        $this->actingAs($this->seeker)
            ->post(route('work-progress.revision', $this->order->id), ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    #[Test]
    public function hanya_pencari_pesanan_yang_bisa_menyetujui_atau_meminta_revisi(): void
    {
        $this->deliver();

        foreach ([$this->provider, $this->outsider] as $user) {
            $this->actingAs($user)->post(route('work-progress.approve', $this->order->id))->assertForbidden();
            $this->actingAs($user)
                ->post(route('work-progress.revision', $this->order->id), ['reason' => 'Coba minta revisi.'])
                ->assertForbidden();
        }
    }

    #[Test]
    public function tidak_bisa_menyetujui_sebelum_ada_hasil(): void
    {
        $this->actingAs($this->seeker)
            ->post(route('work-progress.approve', $this->order->id))
            ->assertStatus(422);
    }

    #[Test]
    public function file_hasil_hanya_bisa_diunduh_pihak_pesanan(): void
    {
        $this->deliver();
        $progress = WorkProgress::where('order_id', $this->order->id)->latest('id')->first();

        $this->actingAs($this->seeker)->get(route('work-progress.download', $progress->id))->assertOk();
        $this->actingAs($this->provider)->get(route('work-progress.download', $progress->id))->assertOk();
        $this->actingAs($this->outsider)->get(route('work-progress.download', $progress->id))->assertForbidden();
    }

    #[Test]
    public function file_hasil_divalidasi(): void
    {
        $this->deliver(['file' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('file');
        $this->deliver(['file' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf')])
            ->assertSessionHasErrors('file');
        $this->deliver(['description' => ''])->assertSessionHasErrors('description');
    }

    #[Test]
    public function catatan_hasil_dan_revisi_tidak_bisa_dihapus_penyedia(): void
    {
        $this->deliver();
        $progress = WorkProgress::where('order_id', $this->order->id)->latest('id')->first();

        $this->actingAs($this->provider)
            ->delete(route('work-progress.notes.destroy', $progress->id))
            ->assertForbidden();
    }

    #[Test]
    public function jasa_tanpa_revisi_langsung_menolak_permintaan_revisi(): void
    {
        $this->order->update(['maks_revisi' => 0]);
        $this->deliver();

        $this->actingAs($this->seeker)
            ->post(route('work-progress.revision', $this->order->id), ['reason' => 'Tolong ubah warnanya.'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->seeker)
            ->get(route('work-progress.show', $this->order->id))
            ->assertSee('Jasa ini tidak menyediakan revisi');
    }

    #[Test]
    public function penyedia_menetapkan_batas_revisi_di_form_jasa(): void
    {
        $this->actingAs($this->provider)
            ->put(route('services.update', $this->service), [
                'judul'       => $this->service->judul,
                'category_id' => $this->service->category_id,
                'deskripsi'   => $this->service->deskripsi,
                'harga'       => '20.000',
                'durasi'      => '2 hari',
                'maks_revisi' => 3,
                'aktif'       => 1,
            ])->assertSessionHasNoErrors();

        $this->assertSame(3, $this->service->fresh()->maks_revisi);

        $this->actingAs($this->provider)
            ->put(route('services.update', $this->service), [
                'judul' => 'x', 'category_id' => $this->service->category_id, 'deskripsi' => 'x',
                'harga' => '20000', 'durasi' => '2 hari', 'maks_revisi' => 11, 'aktif' => 1,
            ])->assertSessionHasErrors('maks_revisi');
    }
}
