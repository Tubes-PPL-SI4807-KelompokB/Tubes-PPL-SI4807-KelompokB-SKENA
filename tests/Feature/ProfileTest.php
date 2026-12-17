<?php

namespace Tests\Feature;

use App\Models\Experience;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** PBI-01 – halaman profil dan pengalaman. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        return User::create(['name' => 'Nadia', 'email' => $email, 'password' => 'password123']);
    }

    private function experience(array $override = []): array
    {
        return ['experience' => $override + ['name' => 'UKM Desain', 'role' => 'Anggota', 'start_period' => '2025']];
    }

    #[Test]
    public function tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('profile.index'))->assertRedirect(route('login'));
    }

    #[Test]
    public function pengguna_mengelola_pengalamannya_sendiri(): void
    {
        $user = $this->user('a@student.test');

        $this->actingAs($user)->post(route('experiences.store'), $this->experience())->assertRedirect(route('profile.index'));
        $experience = Experience::sole();
        $this->actingAs($user)->get(route('profile.index'))->assertOk()->assertSee('UKM Desain');

        $this->actingAs($user)->put(route('experiences.update', $experience->id), $this->experience(['role' => 'Ketua']));
        $this->assertSame('Ketua', $experience->fresh()->role);

        $this->actingAs($user)->delete(route('experiences.destroy', $experience->id));
        $this->assertSame(0, Experience::count());
    }

    #[Test]
    public function pengalaman_orang_lain_tidak_bisa_diubah_atau_dihapus(): void
    {
        $owner = $this->user('a@student.test');
        $this->actingAs($owner)->post(route('experiences.store'), $this->experience());
        $experience = Experience::sole();
        $other = $this->user('b@student.test');

        $this->actingAs($other)->put(route('experiences.update', $experience->id), $this->experience())->assertNotFound();
        $this->actingAs($other)->delete(route('experiences.destroy', $experience->id))->assertNotFound();
    }
}
