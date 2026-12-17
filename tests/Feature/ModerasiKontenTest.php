<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\ModerasiKonten;
use App\Models\Role;
use App\Models\Report;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ModerasiKontenTest – PBI-03 Manajemen Log Admin (FR-09), bagian Moderasi Konten.
 */
class ModerasiKontenTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->admin = User::create(['role_id' => $role->id, 'name' => 'Admin SKENA', 'email' => 'admin@skena.test', 'password' => 'password123']);

        $provider = User::create(['name' => 'Nadia', 'email' => 'nadia@student.test', 'password' => 'password123', 'student_verification_status' => 'verified']);
        $category = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $this->service = Service::create([
            'provider_id' => $provider->id, 'category_id' => $category->id, 'judul' => 'Desain Poster Acara',
            'deskripsi' => 'Poster acara kampus.', 'harga' => 25000, 'durasi' => '1 hari', 'status' => 'aktif',
        ]);
    }

    private function decide(string $status, ?string $reason = 'Melanggar aturan', array $extra = []): ModerasiKonten
    {
        return ModerasiKonten::create(array_merge([
            'moderator_id' => $this->admin->id, 'content_type' => 'service', 'content_id' => $this->service->id,
            'status' => $status, 'action' => ModerasiKonten::ACTIONS[$status], 'reason' => $reason, 'moderated_at' => now(),
        ], $extra));
    }

    #[Test]
    public function non_admin_tidak_bisa_mengakses_moderasi(): void
    {
        $student = User::where('email', 'nadia@student.test')->sole();

        $this->actingAs($student)->get(route('admin.moderasi.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.moderasi.store'), [
            'content_type' => 'service', 'content_id' => $this->service->id, 'status' => 'dihapus', 'reason' => 'x',
        ])->assertForbidden();
        $this->assertSame(0, ModerasiKonten::count());
    }

    #[Test]
    public function daftar_kosong_lalu_menampilkan_keputusan_dengan_ringkasan_konten(): void
    {
        $this->actingAs($this->admin)->get(route('admin.moderasi.index'))
            ->assertOk()->assertSee('Belum ada keputusan moderasi');

        $this->decide(ModerasiKonten::DISEMBUNYIKAN, 'Kontak di luar platform');

        $this->actingAs($this->admin)->get(route('admin.moderasi.index'))
            ->assertOk()
            ->assertSee('Jasa #' . $this->service->id)
            ->assertSee('Desain Poster Acara')
            ->assertSee('Kontak di luar platform')
            ->assertSee('Disembunyikan');
    }

    #[Test]
    public function admin_menyembunyikan_konten_dan_aksinya_tercatat_di_log(): void
    {
        $this->actingAs($this->admin)->post(route('admin.moderasi.store'), [
            'content_type' => 'service', 'content_id' => $this->service->id,
            'status' => 'disembunyikan', 'reason' => 'Deskripsi memuat nomor WhatsApp.',
        ])->assertRedirect(route('admin.moderasi.index'))->assertSessionHas('success');

        $item = ModerasiKonten::sole();
        $this->assertSame('sembunyikan', $item->action);
        $this->assertSame($this->admin->id, $item->moderator_id);
        $this->assertNotNull($item->moderated_at);

        $log = AdminLog::sole();
        $this->assertSame('moderasi.tambah', $log->action);
        $this->assertSame('ModerasiKonten', $log->target_type);
        $this->assertStringContainsString('Jasa #' . $this->service->id . ' → Disembunyikan', $log->description);
    }

    #[Test]
    public function alasan_wajib_saat_menyembunyikan_atau_menghapus(): void
    {
        $this->actingAs($this->admin)->post(route('admin.moderasi.store'), [
            'content_type' => 'service', 'content_id' => $this->service->id, 'status' => 'dihapus', 'reason' => '',
        ])->assertSessionHasErrorsIn('moderasi', 'reason');

        $this->actingAs($this->admin)->post(route('admin.moderasi.store'), [
            'content_type' => 'service', 'content_id' => $this->service->id, 'status' => 'tampil',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, ModerasiKonten::count());
    }

    #[Test]
    public function konten_yang_tidak_ada_atau_jenis_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->admin)->post(route('admin.moderasi.store'), [
            'content_type' => 'service', 'content_id' => 9999, 'status' => 'tampil',
        ])->assertSessionHasErrorsIn('moderasi', 'content_id');

        $this->actingAs($this->admin)->post(route('admin.moderasi.store'), [
            'content_type' => 'users', 'content_id' => 1, 'status' => 'tampil',
        ])->assertSessionHasErrorsIn('moderasi', 'content_type');

        $this->assertSame(0, ModerasiKonten::count());
        $this->assertSame(0, AdminLog::count());
    }

    #[Test]
    public function mengubah_keputusan_mengunci_konten_dan_mencatat_perubahan_status(): void
    {
        $item = $this->decide(ModerasiKonten::DISEMBUNYIKAN);

        $this->actingAs($this->admin)->put(route('admin.moderasi.update', $item), [
            'content_type' => 'portfolio', 'content_id' => 777, // diabaikan saat mengubah
            'status' => 'tampil', 'reason' => 'Pemilik sudah memperbaiki deskripsi.',
        ])->assertRedirect(route('admin.moderasi.show', $item));

        $item->refresh();
        $this->assertSame('service', $item->content_type);
        $this->assertSame($this->service->id, $item->content_id);
        $this->assertSame('tampil', $item->status);
        $this->assertStringContainsString('dari Disembunyikan menjadi Tampil', AdminLog::sole()->description);
    }

    #[Test]
    public function simpan_tanpa_perubahan_tidak_menambah_log(): void
    {
        $item = $this->decide(ModerasiKonten::TAMPIL, 'Sudah ditinjau');

        $this->actingAs($this->admin)->put(route('admin.moderasi.update', $item), [
            'status' => 'tampil', 'reason' => 'Sudah ditinjau',
        ])->assertRedirect();

        $this->assertSame(0, AdminLog::count());
    }

    #[Test]
    public function hapus_catatan_moderasi_tercatat_dan_kontennya_tetap_ada(): void
    {
        $item = $this->decide(ModerasiKonten::DIHAPUS);

        $this->actingAs($this->admin)->delete(route('admin.moderasi.destroy', $item))
            ->assertRedirect(route('admin.moderasi.index'));

        $this->assertModelMissing($item);
        $this->assertModelExists($this->service);
        $this->assertSame('moderasi.hapus', AdminLog::sole()->action);
    }

    #[Test]
    public function detail_menampilkan_konten_dan_riwayat_keputusan(): void
    {
        $old = $this->decide(ModerasiKonten::DISEMBUNYIKAN, 'Foto buram');
        $new = $this->decide(ModerasiKonten::TAMPIL, 'Foto sudah diganti');

        $this->actingAs($this->admin)->get(route('admin.moderasi.show', $old))
            ->assertOk()
            ->assertSee('Desain Poster Acara')
            ->assertSee('Foto buram')
            ->assertSee('Sudah ada keputusan lebih baru');

        $this->actingAs($this->admin)->get(route('admin.moderasi.show', $new))
            ->assertOk()->assertDontSee('Sudah ada keputusan lebih baru');
    }

    #[Test]
    public function hidden_ids_mengikuti_keputusan_terbaru(): void
    {
        $this->decide(ModerasiKonten::DISEMBUNYIKAN);
        $this->assertSame([$this->service->id], ModerasiKonten::hiddenIds('service')->all());

        $this->decide(ModerasiKonten::TAMPIL, null);
        $this->assertSame([], ModerasiKonten::hiddenIds('service')->all());
    }

    #[Test]
    public function jasa_yang_disembunyikan_tidak_tampil_di_katalog_dan_tidak_bisa_dipesan(): void
    {
        $this->get(route('home'))->assertSee('Desain Poster Acara');
        $this->decide(ModerasiKonten::DISEMBUNYIKAN);

        $this->get(route('home'))->assertDontSee('Desain Poster Acara');
        $this->assertFalse(Service::active()->whereKey($this->service->id)->exists());

        $this->decide(ModerasiKonten::TAMPIL);
        $this->assertTrue(Service::active()->whereKey($this->service->id)->exists());
    }

    #[Test]
    public function keputusan_lama_tidak_bisa_diubah(): void
    {
        $old = $this->decide(ModerasiKonten::DISEMBUNYIKAN);
        $this->decide(ModerasiKonten::TAMPIL);

        $this->actingAs($this->admin)->put(route('admin.moderasi.update', $old), [
            'status' => 'dihapus', 'reason' => 'x',
        ])->assertRedirect(route('admin.moderasi.show', $old))->assertSessionHas('error');

        $this->assertSame(ModerasiKonten::DISEMBUNYIKAN, $old->fresh()->status);
    }

    #[Test]
    public function laporan_lama_yang_tertaut_tetap_ada_di_pilihan(): void
    {
        $report = fn () => Report::forceCreate([
            'reporter_id' => $this->admin->id, 'content_type' => 'service', 'content_id' => $this->service->id,
            'reason' => 'Laporan', 'status' => 'baru',
        ]);
        $first = $report();
        $this->decide(ModerasiKonten::TAMPIL, extra: ['report_id' => $first->id]);
        foreach (range(1, 50) as $i) {
            $report();
        }

        $options = $this->actingAs($this->admin)->get(route('admin.moderasi.index'))->viewData('reports');

        $this->assertContains($first->id, $options->pluck('id')->all());
    }
}
