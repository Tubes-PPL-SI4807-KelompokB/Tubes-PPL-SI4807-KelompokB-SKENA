<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** PBI-01 – pembaruan profil, dan umpan aktivitas dashboard admin (FR-03). */
class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email, array $extra = []): User
    {
        return User::create($extra + ['name' => 'Nadia', 'email' => $email, 'password' => 'password123']);
    }

    #[Test]
    public function hanya_kolom_yang_dikirim_yang_diperbarui_dan_avatar_lama_dihapus(): void
    {
        Storage::fake('public');
        $user = $this->user('a@student.test', ['nim' => '123', 'phone' => '0800']);
        Storage::disk('public')->put('avatars/lama.jpg', 'x');
        Profile::create(['user_id' => $user->id, 'city' => 'Bandung', 'avatar' => 'avatars/lama.jpg']);

        $this->actingAs($user)->put(route('profile.update', $user->id), [
            'name' => 'Nadia Baru', 'phone' => '', 'bio' => 'Halo',
            'avatar' => UploadedFile::fake()->image('baru.jpg'),
            'ktm' => UploadedFile::fake()->create('ktm.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('profile.index'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nadia Baru', $user->name);
        $this->assertNull($user->phone);
        $this->assertSame('123', $user->nim);
        $this->assertSame('pending', $user->student_verification_status);
        $profile = Profile::where('user_id', $user->id)->sole();
        $this->assertSame('Halo', $profile->bio);
        $this->assertSame('Bandung', $profile->city);
        Storage::disk('public')->assertMissing('avatars/lama.jpg');
        Storage::disk('public')->assertExists($profile->avatar);
    }

    #[Test]
    public function orang_lain_ditolak_dan_pesan_validasi_berbahasa_indonesia(): void
    {
        $user = $this->user('a@student.test');
        $other = $this->user('b@student.test');

        $this->actingAs($other)->put(route('profile.update', $user->id), ['name' => ''])->assertForbidden();
        $this->actingAs($user)->put(route('profile.update', $user->id), ['name' => '', 'website' => 'x'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'website' => 'Website harus berupa URL lengkap (https://...).']);
    }

    #[Test]
    public function dashboard_admin_menampilkan_aktivitas_terbaru(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin = $this->user('admin@skena.test', ['role_id' => $role->id]);
        $student = Role::firstOrCreate(['name' => 'freelancer'], ['display_name' => 'Freelancer']);
        $this->user('c@student.test', ['role_id' => $student->id, 'name' => 'Mahasiswa Baru', 'nim' => '999']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Mahasiswa Baru (NIM 999) mendaftar dan menunggu verifikasi.');

        $this->assertSame(1, $response->viewData('activityTotal'));
        $this->assertSame('Menunggu Verifikasi', $response->viewData('activities')->first()['badge']);
    }
}
