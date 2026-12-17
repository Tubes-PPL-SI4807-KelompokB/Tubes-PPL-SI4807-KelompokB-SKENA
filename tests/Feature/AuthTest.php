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
    public function mahasiswa_dapat_mendaftar_dengan_email_kampus(): void
    {
        $this->register()->assertRedirect(route('verification.notice'));

        $this->assertAuthenticated();
        $this->assertSame('unverified', User::sole()->student_verification_status);
    }

    #[Test]
    public function email_di_luar_kampus_ditolak(): void
    {
        $this->register(['email' => 'orang@gmail.com'])->assertRedirect(route('register.email-invalid'));

        $this->assertGuest();
        $this->assertSame(0, User::count());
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
}
