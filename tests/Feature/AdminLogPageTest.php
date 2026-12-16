<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * AdminLogPageTest – PBI-03 Manajemen Log Admin (FR-09):
 * halaman daftar & detail log, serta pencatatan aksi dari modul Pengguna, Role, dan Voucher.
 */
class AdminLogPageTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $r = Role::firstOrCreate(['name' => $role], ['display_name' => ucfirst($role)]);

        return User::create([
            'role_id' => $r->id, 'name' => ucfirst($role) . ' ' . $email, 'email' => $email,
            'password' => 'password123', 'student_verification_status' => 'verified',
        ]);
    }

    private function admin(): User
    {
        return $this->userWithRole('admin', 'admin@skena.test');
    }

    private function log(User $admin, string $action, string $desc, ?string $at = null): AdminLog
    {
        $log = AdminLog::create(['admin_id' => $admin->id, 'action' => $action, 'description' => $desc]);
        if ($at) {
            $log->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }

        return $log;
    }

    #[Test]
    public function non_admin_tidak_bisa_membuka_log_admin(): void
    {
        $student = $this->userWithRole('freelancer', 'mhs@student.test');
        $log = $this->log($this->admin(), 'kategori.tambah', 'Menambah kategori');

        $this->actingAs($student)->get(route('admin.logs.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.logs.show', $log))->assertForbidden();
    }

    #[Test]
    public function daftar_log_menampilkan_aksi_terbaru_dan_keadaan_kosong(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.logs.index'))
            ->assertOk()->assertSee('Belum ada aksi admin');

        $this->log($admin, 'kategori.tambah', 'Menambah kategori "Desain"');

        $this->actingAs($admin)->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Kategori Ditambahkan')
            ->assertSee('Menambah kategori &quot;Desain&quot;', false);
    }

    #[Test]
    public function log_bisa_disaring_per_modul_kata_kunci_dan_tanggal(): void
    {
        $admin = $this->admin();
        $this->log($admin, 'kategori.tambah', 'Menambah kategori Desain', '2026-12-01 03:00:00');
        $this->log($admin, 'voucher.hapus', 'Menghapus voucher HEMAT', '2026-12-10 03:00:00');

        $this->actingAs($admin)->get(route('admin.logs.index', ['modul' => 'voucher']))
            ->assertSee('Menghapus voucher HEMAT')->assertDontSee('Menambah kategori Desain');

        $this->actingAs($admin)->get(route('admin.logs.index', ['q' => 'desain']))
            ->assertSee('Menambah kategori Desain')->assertDontSee('Menghapus voucher HEMAT');

        $this->actingAs($admin)->get(route('admin.logs.index', ['dari' => '2026-12-05', 'sampai' => '2026-12-31']))
            ->assertSee('Menghapus voucher HEMAT')->assertDontSee('Menambah kategori Desain');
    }

    #[Test]
    public function filter_yang_keliru_tidak_membuat_halaman_error(): void
    {
        $admin = $this->admin();
        $this->log($admin, 'kategori.tambah', 'Menambah kategori Desain');

        $this->actingAs($admin)
            ->get(route('admin.logs.index', ['dari' => '2026-12-31', 'sampai' => '2026-12-01', 'modul' => 'tidak-ada', 'admin' => 'abc']))
            ->assertOk()
            ->assertSee('Tanggal akhir lebih awal dari tanggal awal')
            ->assertSee('Menambah kategori Desain');
    }

    #[Test]
    public function detail_log_menampilkan_rincian_dan_riwayat_target(): void
    {
        $admin = $this->admin();
        $voucher = Voucher::create([
            'code' => 'HEMAT', 'type' => 'nominal', 'value' => 5000, 'start_date' => today(), 'end_date' => today()->addDay(),
            'quota' => 10, 'used_count' => 0, 'is_active' => true,
        ]);
        $first = AdminLog::create(['admin_id' => $admin->id, 'action' => 'voucher.tambah', 'description' => 'Menambah voucher HEMAT', 'target_type' => 'Voucher', 'target_id' => $voucher->id, 'ip_address' => '10.0.0.9']);
        AdminLog::create(['admin_id' => $admin->id, 'action' => 'voucher.ubah', 'description' => 'Mengubah voucher HEMAT', 'target_type' => 'Voucher', 'target_id' => $voucher->id]);

        $this->actingAs($admin)->get(route('admin.logs.show', $first))
            ->assertOk()
            ->assertSee('Voucher Ditambahkan')
            ->assertSee('10.0.0.9')
            ->assertSee('Voucher Diperbarui')                       // riwayat target yang sama
            ->assertSee(route('admin.vouchers.edit', $voucher->id)); // tautan ke target
    }

    #[Test]
    public function log_admin_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->assertFalse(app('router')->has('admin.logs.update'));
        $this->assertFalse(app('router')->has('admin.logs.destroy'));
        $this->assertFalse(app('router')->has('admin.logs.store'));
    }

    #[Test]
    public function aksi_pada_pengguna_tercatat(): void
    {
        $admin = $this->admin();
        $target = $this->userWithRole('freelancer', 'target@student.test');
        $target->update(['student_verification_status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.users.verify', $target->id), ['status' => 'verified'])->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.users.status', $target->id))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $target->id))->assertRedirect();

        $this->assertSame(
            ['pengguna.verifikasi', 'pengguna.nonaktif', 'pengguna.hapus'],
            AdminLog::orderBy('id')->pluck('action')->all()
        );
        $this->assertSame($target->id, AdminLog::where('action', 'pengguna.hapus')->value('target_id'));
    }

    #[Test]
    public function aksi_pada_role_dan_voucher_tercatat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.roles.store'), ['display_name' => 'Moderator Kampus'])->assertRedirect();
        $role = Role::where('name', 'moderator_kampus')->sole();
        $this->actingAs($admin)->put(route('admin.roles.update', $role), ['permissions' => []])->assertRedirect(); // tanpa perubahan → tidak dicatat

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'code' => 'promo10', 'type' => 'percent', 'value' => '10',
            'start_date' => '2026-11-01', 'end_date' => '2026-12-31', 'quota' => '200', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $voucher = Voucher::where('code', 'PROMO10')->sole();
        $this->actingAs($admin)->delete(route('admin.vouchers.destroy', $voucher->id))->assertRedirect();

        $this->assertSame(
            ['role.tambah', 'voucher.tambah', 'voucher.hapus'],
            AdminLog::orderBy('id')->pluck('action')->all()
        );
        $this->assertTrue(AdminLog::where('action', 'voucher.hapus')->where('description', 'like', '%PROMO10%')->exists());
    }
}
