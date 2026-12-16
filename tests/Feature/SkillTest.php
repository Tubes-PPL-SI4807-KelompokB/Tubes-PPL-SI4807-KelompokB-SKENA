<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * SkillTest – PBI-02 Manajemen Skill (FR-08)
 */
class SkillTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->makeUser('earliyanza');
    }

    private function makeUser(string $name, string $status = 'verified'): User
    {
        return User::create([
            'name' => ucfirst($name), 'email' => "{$name}@student.telkomuniversity.ac.id",
            'password' => 'password123', 'email_verified_at' => now(), 'student_verification_status' => $status,
        ]);
    }

    private function makeSkill(User $user, string $name = 'Desain Presentasi', array $o = []): UserSkill
    {
        $skill = Skill::firstOrCreate(['name' => $name, 'category' => $o['category'] ?? 'Desain']);
        unset($o['category']);

        return UserSkill::create(array_merge([
            'user_id' => $user->id, 'skill_id' => $skill->id, 'proficiency' => 'mahir',
            'experience_months' => 24, 'experience_years' => 2, 'is_featured' => false,
        ], $o));
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'name' => 'SQL & Basis Data', 'category' => 'Tutor', 'proficiency' => 'menengah',
            'experience_amount' => 1, 'experience_unit' => 'tahun', 'is_featured' => 1,
        ], $o);
    }

    #[Test]
    public function tamu_diarahkan_ke_login(): void
    {
        $this->get(route('skills.index'))->assertRedirect(route('login'));
        $this->post(route('skills.store'), $this->payload())->assertRedirect(route('login'));
    }

    #[Test]
    public function daftar_hanya_menampilkan_skill_milik_sendiri(): void
    {
        $this->makeSkill($this->owner, 'Desain Presentasi', ['is_featured' => true]);
        $this->makeSkill($this->makeUser('anindya'), 'Editing Video', ['category' => 'Video']);

        $this->actingAs($this->owner)->get(route('skills.index'))
            ->assertOk()
            ->assertSee('Desain Presentasi')
            ->assertSee('2 tahun pengalaman')
            ->assertSee('1 skill · 1 unggulan')
            ->assertDontSee('Editing Video');
    }

    #[Test]
    public function keadaan_kosong_tampil_jika_belum_ada_skill(): void
    {
        $this->actingAs($this->owner)->get(route('skills.index'))
            ->assertOk()->assertSee('Belum ada skill');
    }

    #[Test]
    public function filter_kategori_dan_pencarian(): void
    {
        $this->makeSkill($this->owner, 'Desain Poster');
        $this->makeSkill($this->owner, 'SQL & Basis Data', ['category' => 'Tutor']);

        $this->actingAs($this->owner)->get(route('skills.index', ['kategori' => 'Tutor']))
            ->assertSee('SQL &amp; Basis Data', false)->assertDontSee('Desain Poster');

        $this->actingAs($this->owner)->get(route('skills.index', ['q' => 'poster']))
            ->assertSee('Desain Poster')->assertDontSee('SQL &amp; Basis Data', false);

        $this->actingAs($this->owner)->get(route('skills.index', ['q' => 'tidak-ada']))
            ->assertSee('Tidak ada skill yang cocok');
    }

    #[Test]
    public function tambah_skill_dengan_bukti_keahlian(): void
    {
        $file = UploadedFile::fake()->create('sertifikat-sql.pdf', 300, 'application/pdf');

        $this->actingAs($this->owner)
            ->post(route('skills.store'), $this->payload(['proof' => $file]))
            ->assertRedirect(route('skills.index'))
            ->assertSessionHas('success', 'Skill "SQL & Basis Data" berhasil disimpan');

        $us = UserSkill::with('skill')->sole();
        $this->assertSame($this->owner->id, $us->user_id);
        $this->assertSame('SQL & Basis Data', $us->skill->name);
        $this->assertSame('Tutor', $us->skill->category);
        $this->assertSame(12, $us->experience_months);
        $this->assertEquals(1.0, $us->experience_years);
        $this->assertTrue($us->is_featured);
        $this->assertSame('sertifikat-sql.pdf', $us->proof_name);
        Storage::disk('public')->assertExists($us->proof_path);
    }

    #[Test]
    public function skill_katalog_dipakai_ulang_tanpa_membedakan_huruf(): void
    {
        Skill::create(['name' => 'SQL & Basis Data', 'category' => 'Tutor']);

        $this->actingAs($this->owner)->post(route('skills.store'), $this->payload(['name' => '  sql &  basis data ']));

        $this->assertSame(1, Skill::count());
        $this->assertSame(1, UserSkill::count());
    }

    #[Test]
    public function validasi_isian_wajib_dan_format_berkas(): void
    {
        $this->actingAs($this->owner)
            ->from(route('skills.index'))
            ->post(route('skills.store'), $this->payload([
                'name' => '', 'category' => 'Musik', 'proficiency' => 'ahli', 'experience_amount' => -1,
                'proof' => UploadedFile::fake()->create('virus.exe', 10),
            ]))
            ->assertRedirect(route('skills.index'))
            ->assertSessionHasErrorsIn('skill', ['name', 'category', 'proficiency', 'experience_amount', 'proof']);

        $this->assertSame(0, UserSkill::count());

        $this->actingAs($this->owner)->post(route('skills.store'), $this->payload(['name' => '']));
        $this->actingAs($this->owner)->get(route('skills.index'))->assertSee('Nama skill wajib diisi.');
    }

    #[Test]
    public function skill_yang_sama_tidak_boleh_ditambah_dua_kali(): void
    {
        $this->makeSkill($this->owner, 'SQL & Basis Data', ['category' => 'Tutor']);

        $this->actingAs($this->owner)->post(route('skills.store'), $this->payload())
            ->assertSessionHasErrorsIn('skill', ['name']);

        $this->assertSame(1, UserSkill::count());
    }

    #[Test]
    public function ubah_skill_mengganti_bukti_lama(): void
    {
        $old = UploadedFile::fake()->create('lama.pdf', 10)->store('skills', 'public');
        $us = $this->makeSkill($this->owner, 'Desain Presentasi', ['proof_path' => $old, 'proof_name' => 'lama.pdf']);

        $this->actingAs($this->owner)->put(route('skills.update', $us), $this->payload([
            'name' => 'Desain Presentasi', 'category' => 'Desain', 'proficiency' => 'pemula',
            'experience_amount' => 8, 'experience_unit' => 'bulan', 'is_featured' => 0,
            'proof' => UploadedFile::fake()->image('hasil.png'),
        ]))->assertRedirect(route('skills.index'))->assertSessionHas('success');

        $us->refresh();
        $this->assertSame('pemula', $us->proficiency);
        $this->assertSame(8, $us->experience_months);
        $this->assertSame('8 bulan pengalaman', $us->experience_label);
        $this->assertSame('hasil.png', $us->proof_name);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($us->proof_path);
    }

    #[Test]
    public function ubah_tanpa_mengganti_nama_tidak_dianggap_duplikat(): void
    {
        $us = $this->makeSkill($this->owner, 'SQL & Basis Data', ['category' => 'Tutor']);

        $this->actingAs($this->owner)->put(route('skills.update', $us), $this->payload(['proficiency' => 'mahir']))
            ->assertSessionHasNoErrors();

        $this->assertSame('mahir', $us->fresh()->proficiency);
    }

    #[Test]
    public function tandai_dan_lepas_unggulan(): void
    {
        $us = $this->makeSkill($this->owner);

        $this->actingAs($this->owner)->patch(route('skills.featured', $us))->assertSessionHas('success');
        $this->assertTrue($us->fresh()->is_featured);

        $this->actingAs($this->owner)->patch(route('skills.featured', $us));
        $this->assertFalse($us->fresh()->is_featured);
    }

    #[Test]
    public function hapus_skill_beserta_buktinya(): void
    {
        $path = UploadedFile::fake()->create('bukti.pdf', 10)->store('skills', 'public');
        $us = $this->makeSkill($this->owner, 'Desain Presentasi', ['proof_path' => $path]);

        $this->actingAs($this->owner)->delete(route('skills.destroy', $us))
            ->assertRedirect(route('skills.index'))
            ->assertSessionHas('success', 'Skill "Desain Presentasi" berhasil dihapus');

        $this->assertModelMissing($us);
        $this->assertSame(1, Skill::count(), 'katalog skill tetap ada');
        Storage::disk('public')->assertMissing($path);
    }

    #[Test]
    public function tidak_bisa_mengubah_atau_menghapus_skill_orang_lain(): void
    {
        $us = $this->makeSkill($this->makeUser('anindya'));

        $this->actingAs($this->owner)->put(route('skills.update', $us), $this->payload())->assertForbidden();
        $this->actingAs($this->owner)->patch(route('skills.featured', $us))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('skills.destroy', $us))->assertForbidden();
        $this->assertModelExists($us);
    }

    #[Test]
    public function mahasiswa_belum_terverifikasi_tidak_bisa_menambah_skill(): void
    {
        $pending = $this->makeUser('baru', 'pending');

        $this->actingAs($pending)->post(route('skills.store'), $this->payload())->assertRedirect();
        $this->assertSame(0, UserSkill::count());
    }

    #[Test]
    public function skill_unggulan_tampil_di_profil(): void
    {
        $this->makeSkill($this->owner, 'Desain Presentasi', ['is_featured' => true]);
        $this->makeSkill($this->owner, 'Editing Video', ['category' => 'Video']);

        $this->actingAs($this->owner)->get(route('profile.index'))
            ->assertOk()->assertSee('Desain Presentasi · Mahir')->assertDontSee('Editing Video');
    }

    #[Test]
    public function seeder_berjalan_tanpa_dan_dengan_akun_contoh(): void
    {
        $this->seed(\Database\Seeders\SkillSeeder::class);
        $this->assertSame(6, UserSkill::where('user_id', $this->owner->id)->count());
        $this->assertSame(3, UserSkill::where('user_id', $this->owner->id)->featured()->count());

        $this->seed(\Database\Seeders\SkillSeeder::class); // idempoten
        $this->assertSame(6, UserSkill::count());
    }
}
