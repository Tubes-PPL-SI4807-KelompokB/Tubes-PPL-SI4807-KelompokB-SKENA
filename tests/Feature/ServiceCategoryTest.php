<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ServiceCategoryTest – PBI-05 Manajemen Kategori Jasa (FR-11)
 */
class ServiceCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $r = Role::firstOrCreate(['name' => $role], ['display_name' => ucfirst($role)]);

        return User::firstOrCreate(
            ['email' => "$role@skena.test"],
            ['role_id' => $r->id, 'name' => ucfirst($role), 'password' => 'password123'],
        );
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    #[Test]
    public function non_admin_tidak_bisa_membuka_halaman_kategori(): void
    {
        $this->actingAs($this->userWithRole('freelancer'))
            ->get(route('admin.categories.index'))->assertForbidden();
    }

    #[Test]
    public function admin_melihat_daftar_dengan_jumlah_jasa(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Desain PPT dan poster.']);
        $admin = $this->admin();
        Service::create([
            'provider_id' => $admin->id, 'category_id' => $cat->id, 'judul' => 'PPT', 'deskripsi' => '-',
            'harga' => 20000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);

        $this->actingAs($admin)->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kategori Jasa')
            ->assertSee('Desain PPT dan poster.')
            ->assertSeeInOrder(['Desain', '1', 'jasa']);
    }

    #[Test]
    public function keadaan_kosong_tampil_bila_belum_ada_kategori(): void
    {
        $this->actingAs($this->admin())->get(route('admin.categories.index'))
            ->assertOk()->assertSee('Belum ada kategori');
    }

    #[Test]
    public function pencarian_menyaring_kategori(): void
    {
        ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Poster']);
        ServiceCategory::create(['nama_kategori' => 'Tutor', 'deskripsi' => 'Bimbingan SQL']);

        $this->actingAs($this->admin())->get(route('admin.categories.index', ['q' => 'sql']))
            ->assertSee('Tutor')->assertDontSee('Poster');

        $this->actingAs($this->admin())->get(route('admin.categories.index', ['q' => 'zzz']))
            ->assertSee('Tidak ada kategori yang cocok dengan');
    }

    #[Test]
    public function admin_bisa_menambah_kategori(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), ['nama_kategori' => 'Fotografi', 'deskripsi' => 'Foto produk UMKM.'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success', 'Kategori "Fotografi" berhasil disimpan');

        $this->assertDatabaseHas('service_categories', ['nama_kategori' => 'Fotografi']);
    }

    #[Test]
    public function nama_kategori_wajib_dan_unik(): void
    {
        ServiceCategory::create(['nama_kategori' => 'Desain']);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), ['nama_kategori' => ''])
            ->assertSessionHasErrors('nama_kategori', null, 'category');

        $this->actingAs($this->admin())->post(route('admin.categories.store'), ['nama_kategori' => 'Desain'])
            ->assertSessionHasErrors('nama_kategori', null, 'category');

        $this->assertDatabaseCount('service_categories', 1);
    }

    #[Test]
    public function admin_bisa_mengubah_kategori(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain']);

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Desain Grafis', 'deskripsi' => 'Logo & poster'])
            ->assertSessionHas('success');

        $this->assertSame('Desain Grafis', $cat->fresh()->nama_kategori);
    }

    #[Test]
    public function ubah_dengan_nama_sama_tidak_dianggap_duplikat(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain']);

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Desain', 'deskripsi' => 'Baru'])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function kategori_kosong_bisa_dihapus(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Lainnya']);

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $cat))->assertSessionHas('success');

        $this->assertDatabaseMissing('service_categories', ['id' => $cat->id]);
    }

    #[Test]
    public function kategori_yang_masih_dipakai_jasa_tidak_bisa_dihapus(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $admin = $this->admin();
        Service::create([
            'provider_id' => $admin->id, 'category_id' => $cat->id, 'judul' => 'PPT', 'deskripsi' => '-',
            'harga' => 20000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat))->assertSessionHas('error');

        $this->assertDatabaseHas('service_categories', ['id' => $cat->id]);
    }

    #[Test]
    public function non_admin_tidak_bisa_menambah_kategori(): void
    {
        $this->actingAs($this->userWithRole('freelancer'))
            ->post(route('admin.categories.store'), ['nama_kategori' => 'Hack'])->assertForbidden();

        $this->assertDatabaseCount('service_categories', 0);
    }

    #[Test]
    public function nama_kategori_unik_tanpa_membedakan_huruf_dan_spasi(): void
    {
        $desain = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $video = ServiceCategory::create(['nama_kategori' => 'Video']);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), ['nama_kategori' => '  desain  '])
            ->assertSessionHasErrors('nama_kategori', null, 'category');
        $this->actingAs($this->admin())->put(route('admin.categories.update', $video), ['nama_kategori' => 'DESAIN'])
            ->assertSessionHasErrors('nama_kategori', null, 'category');
        $this->actingAs($this->admin())->put(route('admin.categories.update', $desain), ['nama_kategori' => 'desain'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('service_categories', 2);
        $this->assertSame('desain', $desain->fresh()->nama_kategori);
    }

    #[Test]
    public function tambah_ubah_hapus_kategori_tercatat_di_log_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['nama_kategori' => 'Fotografi']);
        $cat = ServiceCategory::where('nama_kategori', 'Fotografi')->sole();
        $this->actingAs($admin)->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Foto & Media']);
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat));

        $logs = AdminLog::orderBy('id')->get();
        $this->assertSame(['kategori.tambah', 'kategori.ubah', 'kategori.hapus'], $logs->pluck('action')->all());
        $this->assertSame('Mengubah kategori "Fotografi" menjadi "Foto & Media"', $logs[1]->description);
        $this->assertTrue($logs->every(fn ($l) => $l->admin_id === $admin->id
            && $l->target_type === 'ServiceCategory' && $l->target_id === $cat->id));
    }

    #[Test]
    public function aksi_yang_gagal_tidak_dicatat(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain']);
        $admin = $this->admin();
        Service::create([
            'provider_id' => $admin->id, 'category_id' => $cat->id, 'judul' => 'PPT', 'deskripsi' => '-',
            'harga' => 20000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);

        $this->actingAs($admin)->post(route('admin.categories.store'), ['nama_kategori' => '']);
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat));
        $this->actingAs($this->userWithRole('freelancer'))->post(route('admin.categories.store'), ['nama_kategori' => 'Hack']);

        $this->assertSame(0, AdminLog::count());
    }

    #[Test]
    public function kategori_dan_log_gagal_bersama_bila_pencatatan_gagal(): void
    {
        $admin = $this->admin();
        $cat = ServiceCategory::create(['nama_kategori' => 'Lainnya']);
        AdminLog::creating(fn () => throw new \RuntimeException('Log gagal ditulis'));
        $this->withoutExceptionHandling();

        foreach ([
            fn () => $this->actingAs($admin)->post(route('admin.categories.store'), ['nama_kategori' => 'Fotografi']),
            fn () => $this->actingAs($admin)->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Lain-lain']),
            fn () => $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat)),
        ] as $send) {
            try {
                $send();
                $this->fail('Aksi seharusnya gagal karena log tidak bisa ditulis.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Log gagal ditulis', $e->getMessage());
            }
        }

        $this->assertDatabaseMissing('service_categories', ['nama_kategori' => 'Fotografi']);
        $this->assertSame('Lainnya', $cat->fresh()?->nama_kategori);
        $this->assertSame(0, AdminLog::count());
    }

    #[Test]
    public function simpan_tanpa_perubahan_tidak_dicatat(): void
    {
        $cat = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Poster']);

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Desain', 'deskripsi' => 'Poster'])
            ->assertSessionHas('success');
        $this->assertSame(0, AdminLog::count());

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $cat), ['nama_kategori' => 'Desain', 'deskripsi' => 'Poster & logo']);
        $this->assertSame(['Mengubah kategori "Desain"'], AdminLog::pluck('description')->all());
    }

    #[Test]
    public function nama_duplikat_yang_lolos_validasi_ditampilkan_sebagai_galat(): void
    {
        // Admin lain menyimpan nama yang sama tepat setelah validasi kita lolos.
        ServiceCategory::creating(fn (ServiceCategory $c) => \Illuminate\Support\Facades\DB::table('service_categories')
            ->insert(['nama_kategori' => $c->nama_kategori, 'created_at' => now(), 'updated_at' => now()]));

        $this->actingAs($this->admin())->post(route('admin.categories.store'), ['nama_kategori' => 'Fotografi'])
            ->assertRedirect()
            ->assertSessionHasErrors(['nama_kategori' => 'Kategori dengan nama ini sudah ada. Pakai nama lain atau ubah kategori yang sudah ada.'], null, 'category');

        $this->assertSame(0, AdminLog::count());
    }
}
