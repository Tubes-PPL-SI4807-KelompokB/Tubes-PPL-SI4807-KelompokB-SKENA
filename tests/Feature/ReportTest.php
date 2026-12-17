<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ReportTest – PBI-18 Manajemen Laporan/Pengaduan (FR-24).
 * Sisi pelapor (CRUD laporan sendiri) dan sisi admin (tinjau & tandai status).
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $other;
    private User $admin;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $this->admin = User::create(['role_id' => $role->id, 'name' => 'Admin SKENA', 'email' => 'admin@skena.test', 'password' => 'password123']);
        $this->user  = User::create(['name' => 'Rizal', 'email' => 'rizal@student.test', 'password' => 'password123', 'student_verification_status' => 'verified']);
        $this->other = User::create(['name' => 'Aprilia', 'email' => 'aprilia@student.test', 'password' => 'password123', 'student_verification_status' => 'verified']);

        $category = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $this->service = Service::create([
            'provider_id' => $this->other->id, 'category_id' => $category->id, 'judul' => 'Desain Poster Acara',
            'deskripsi' => 'Poster acara kampus.', 'harga' => 25000, 'durasi' => '1 hari', 'status' => 'aktif',
        ]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'content_type' => 'service',
            'content_id'   => $this->service->id,
            'reason'       => 'Transaksi di luar platform',
            'description'  => 'Penyedia meminta transfer langsung di luar SKENA.',
        ], $extra);
    }

    private function makeReport(?User $owner = null, string $status = Report::BARU): Report
    {
        return Report::create($this->payload() + ['reporter_id' => ($owner ?? $this->user)->id, 'status' => $status]);
    }

    // ── Sisi pelapor ────────────────────────────────────────────

    #[Test]
    public function tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.create'))->assertRedirect(route('login'));
    }

    #[Test]
    public function daftar_kosong_lalu_hanya_menampilkan_laporan_milik_sendiri(): void
    {
        $this->actingAs($this->user)->get(route('reports.index'))
            ->assertOk()->assertSee('Belum ada laporan');

        $mine   = $this->makeReport();
        $theirs = Report::create($this->payload(['reason' => 'Spam']) + ['reporter_id' => $this->other->id, 'status' => Report::BARU]);

        $this->actingAs($this->user)->get(route('reports.index'))
            ->assertOk()
            ->assertSee($mine->code)
            ->assertDontSee($theirs->code);
    }

    #[Test]
    public function form_buat_laporan_terisi_dari_tautan_konten(): void
    {
        $this->actingAs($this->user)
            ->get(route('reports.create', ['jenis' => 'service', 'konten' => $this->service->id]))
            ->assertOk()
            ->assertSee('Laporkan Konten')
            ->assertSee('value="' . $this->service->id . '"', false);
    }

    #[Test]
    public function pengguna_bisa_membuat_laporan(): void
    {
        $response = $this->actingAs($this->user)->post(route('reports.store'), $this->payload());

        $report = Report::sole();
        $response->assertRedirect(route('reports.show', $report));
        $this->assertSame($this->user->id, $report->reporter_id);
        $this->assertSame(Report::BARU, $report->status);
        $this->assertSame('Transaksi di luar platform', $report->reason);
    }

    #[Test]
    public function laporan_ditolak_jika_input_tidak_valid(): void
    {
        $this->actingAs($this->user)
            ->post(route('reports.store'), ['content_type' => 'video', 'content_id' => 'abc', 'reason' => 'Bebas', 'description' => 'pendek'])
            ->assertSessionHasErrors(['content_type', 'content_id', 'reason', 'description']);

        $this->actingAs($this->user)
            ->post(route('reports.store'), $this->payload(['content_id' => 9999]))
            ->assertSessionHasErrors(['content_id' => 'Jasa #9999 tidak ditemukan. Periksa kembali ID kontennya.']);

        $this->assertSame(0, Report::count());
    }

    #[Test]
    public function tidak_bisa_melaporkan_konten_yang_sama_dua_kali_selama_masih_ditinjau(): void
    {
        $this->makeReport();

        $this->actingAs($this->user)
            ->post(route('reports.store'), $this->payload(['reason' => 'Spam']))
            ->assertSessionHasErrors('content_id');

        $this->assertSame(1, Report::count());
    }

    #[Test]
    public function pelapor_bisa_melihat_mengubah_dan_menarik_laporan_baru(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->user)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Desain Poster Acara')->assertSee('Tarik Laporan');

        $this->actingAs($this->user)->get(route('reports.edit', $report))->assertOk();

        $this->actingAs($this->user)
            ->put(route('reports.update', $report), $this->payload(['reason' => 'Spam']))
            ->assertRedirect(route('reports.show', $report));
        $this->assertSame('Spam', $report->fresh()->reason);

        $this->actingAs($this->user)->delete(route('reports.destroy', $report))
            ->assertRedirect(route('reports.index'));
        $this->assertModelMissing($report);
    }

    #[Test]
    public function laporan_orang_lain_tidak_terlihat(): void
    {
        $report = $this->makeReport($this->other);

        $this->actingAs($this->user)->get(route('reports.show', $report))->assertNotFound();
        $this->actingAs($this->user)->get(route('reports.edit', $report))->assertNotFound();
        $this->actingAs($this->user)->put(route('reports.update', $report), $this->payload())->assertNotFound();
        $this->actingAs($this->user)->delete(route('reports.destroy', $report))->assertNotFound();
        $this->assertModelExists($report);
    }

    #[Test]
    public function laporan_yang_sudah_diproses_tidak_bisa_diubah_atau_ditarik(): void
    {
        $report = $this->makeReport(status: Report::DIPROSES);

        $this->actingAs($this->user)->get(route('reports.show', $report))
            ->assertOk()->assertDontSee('Tarik Laporan');
        $this->actingAs($this->user)->get(route('reports.edit', $report))->assertForbidden();
        $this->actingAs($this->user)->put(route('reports.update', $report), $this->payload(['reason' => 'Spam']))->assertForbidden();
        $this->actingAs($this->user)->delete(route('reports.destroy', $report))->assertForbidden();
        $this->assertSame('Transaksi di luar platform', $report->fresh()->reason);
    }

    #[Test]
    public function laporan_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->user)->get(route('reports.show', 999))->assertNotFound();
        $this->actingAs($this->user)->get(route('reports.edit', 999))->assertNotFound();
        $this->actingAs($this->user)->delete(route('reports.destroy', 999))->assertNotFound();
    }

    // ── Sisi admin ──────────────────────────────────────────────

    #[Test]
    public function mahasiswa_tidak_bisa_membuka_halaman_laporan_admin(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->user)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($this->user)->put(route('admin.reports.update', $report), ['status' => Report::SELESAI, 'resolution_notes' => 'x'])->assertForbidden();
        $this->assertSame(Report::BARU, $report->fresh()->status);
    }

    #[Test]
    public function admin_melihat_semua_laporan_pengguna_dan_bisa_menyaring_status(): void
    {
        $baru     = $this->makeReport();
        $diproses = Report::create($this->payload(['reason' => 'Spam']) + ['reporter_id' => $this->other->id, 'status' => Report::DIPROSES]);

        $this->actingAs($this->admin)->get(route('admin.reports.index'))
            ->assertOk()->assertSee($baru->code)->assertSee($diproses->code);

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['status' => Report::DIPROSES]))
            ->assertOk()->assertSee($diproses->code)->assertDontSee($baru->code);

        $this->actingAs($this->admin)->get(route('admin.reports.show', $baru))
            ->assertOk()->assertSee('Rizal')->assertSee('Desain Poster Acara')->assertSee('Tindak Konten');
    }

    #[Test]
    public function admin_menandai_laporan_tercatat_di_log_dan_pelapor_mendapat_notifikasi(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->admin)
            ->put(route('admin.reports.update', $report), ['status' => Report::SELESAI, 'resolution_notes' => 'Jasa sudah disembunyikan.'])
            ->assertRedirect(route('admin.reports.show', $report));

        $report->refresh();
        $this->assertSame(Report::SELESAI, $report->status);
        $this->assertSame($this->admin->id, $report->handled_by);
        $this->assertNotNull($report->handled_at);

        $log = AdminLog::sole();
        $this->assertSame('laporan.ubah', $log->action);
        $this->assertSame('Status Laporan Diperbarui', $log->title);

        $note = Notification::where('user_id', $this->user->id)->sole();
        $this->assertSame(route('reports.show', $report), $note->url);

        $this->actingAs($this->user)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Jasa sudah disembunyikan.');
    }

    #[Test]
    public function catatan_wajib_saat_menandai_selesai_dan_status_baru_tidak_bisa_dipilih(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->admin)
            ->put(route('admin.reports.update', $report), ['status' => Report::SELESAI])
            ->assertSessionHasErrors('resolution_notes');

        $this->actingAs($this->admin)
            ->put(route('admin.reports.update', $report), ['status' => Report::BARU])
            ->assertSessionHasErrors('status');

        $this->assertSame(Report::BARU, $report->fresh()->status);
        $this->assertSame(0, AdminLog::count());
    }
}
