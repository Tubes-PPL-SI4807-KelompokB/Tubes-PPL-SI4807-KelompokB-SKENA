<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** FR-01, FR-02 – registrasi, masuk, dan keluar. */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $override = [])
    {
        return $this->post(route('register'), $override + [
            'name' => 'Mahasiswa Baru', 'email' => 'baru@student.telkomuniversity.ac.id', 'nim' => '1202210999',
            'password' => 'password123', 'password_confirmation' => 'password123', 'terms' => '1',
        ]);
    }

    #[Test]
    public function pendaftar_dapat_memakai_email_apa_saja_tanpa_verifikasi(): void
    {
        $this->register(['email' => 'orang@gmail.com'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('orang@gmail.com', User::sole()->email);
    }

    #[Test]
    public function masuk_dengan_kata_sandi_benar_lalu_keluar(): void
    {
        $this->register();
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'baru@student.telkomuniversity.ac.id', 'password' => 'salah12345']);
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'baru@student.telkomuniversity.ac.id', 'password' => 'password123']);
        $this->assertAuthenticated();
    }

    private function demoUsers(): void
    {
        foreach (['rizal@student.telkomuniversity.ac.id', 'earliyanza@student.telkomuniversity.ac.id', 'admin@skena.id'] as $email) {
            User::create(['name' => 'Demo', 'email' => $email, 'password' => 'password123', 'status' => 'active']);
        }
    }

    #[Test]
    public function login_cepat_mati_secara_bawaan_di_server(): void
    {
        $this->demoUsers();

        $this->get(route('login'))->assertOk()->assertDontSee('Masuk sebagai Klien');
        $this->post(route('login.demo', 'klien'))->assertNotFound();
        $this->assertGuest();
    }

    #[Test]
    public function login_cepat_klien_dan_penyedia_bila_diaktifkan(): void
    {
        config(['skena.demo_login' => true]);
        $this->demoUsers();

        $this->get(route('login'))->assertOk()
            ->assertSee('Masuk sebagai Klien')
            ->assertSee('Masuk sebagai Penyedia Jasa')
            ->assertDontSee('Masuk sebagai Admin')
            ->assertDontSee('password123');

        $this->post(route('login.demo', 'klien'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'rizal@student.telkomuniversity.ac.id')->first());

        $this->post(route('logout'));
        $this->post(route('login.demo', 'penyedia'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'earliyanza@student.telkomuniversity.ac.id')->first());
    }

    #[Test]
    public function login_cepat_admin_tidak_tersedia_di_server(): void
    {
        config(['skena.demo_login' => true]);
        $this->demoUsers();

        $this->post(route('login.demo', 'admin'))->assertNotFound();
        $this->assertGuest();
    }

    #[Test]
    public function login_cepat_menolak_akun_demo_yang_nonaktif(): void
    {
        config(['skena.demo_login' => true]);
        User::create(['name' => 'Demo', 'email' => 'rizal@student.telkomuniversity.ac.id', 'password' => 'password123', 'status' => 'inactive']);

        $this->from(route('login'))->post(route('login.demo', 'klien'))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
