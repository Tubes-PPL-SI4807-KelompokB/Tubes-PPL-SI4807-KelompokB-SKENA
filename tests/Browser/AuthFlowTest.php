<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Browser test alur masuk & keluar (Fondasi Bersama, FR-02).
 * Memakai akun dari UserSeeder di database SQLite khusus Dusk (.env.dusk.local).
 */
class AuthFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected bool $seed = true;

    private const STUDENT = 'earliyanza@student.telkomuniversity.ac.id';
    private const ADMIN   = 'admin@skena.id';

    private function login(Browser $browser, string $email, string $password = 'password123'): Browser
    {
        // Browser Dusk dipakai ulang antar test: mulai dari sesi tamu yang bersih.
        $browser->visit('/login');
        $browser->driver->manage()->deleteAllCookies();

        return $browser->visit('/login')
            ->waitFor('#loginForm')
            ->type('#email', $email)
            ->type('#password', $password)
            ->click('#loginForm button[type=submit]');
    }

    public function test_halaman_masuk_menampilkan_form_dan_panel_brand(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)
                ->visit('/login')
                ->assertSee('Masuk ke SKENA')
                ->assertVisible('#email')
                ->assertVisible('#password')
                ->assertSee('Ubah Skill')
                ->assertSee('Mahasiswa Aktif');
        });
    }

    public function test_kata_sandi_salah_menampilkan_pesan_tanpa_masuk(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, self::STUDENT, 'salah-sandi')
                ->waitForText('Email atau kata sandi salah')
                ->assertPathIs('/login')
                ->assertGuest();
        });
    }

    public function test_mahasiswa_masuk_lalu_melihat_kartu_profil_di_menu_samping(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, self::STUDENT)
                ->waitForText('Halo, Earliyanza!')
                ->assertAuthenticated()
                ->click('#openDrawer')
                ->waitFor('#drawer.open .dprof')
                ->assertSeeIn('.dprof', 'Earliyanza')
                ->assertSeeIn('.dprof', 'NIM: 1202210001')
                ->assertSeeIn('.dprof', 'Mahasiswa Aktif')
                ->assertSeeIn('.dprof', 'Pencari & Penyedia');
        });
    }

    public function test_menu_profil_tanpa_ganti_peran_dan_dialog_keluar_bisa_dibatalkan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, self::STUDENT)
                ->waitForText('Halo, Earliyanza!')
                ->click('#profileBtn')
                ->waitFor('#profileMenu.open')
                ->assertSeeIn('#profileMenu', 'Profil Saya')
                ->assertDontSeeIn('#profileMenu', 'Ganti Peran')
                ->click('#profileMenu button[type=submit]')
                ->waitFor('#logoutDialog .dialog')
                ->assertSeeIn('#logoutDialog', 'Yakin Ingin Keluar?')
                ->assertSeeIn('#logoutDialog', 'Earliyanza')
                ->click('#logoutDialog [data-cancel]')
                ->waitUntilMissing('#logoutDialog .dialog')
                ->assertAuthenticated();
        });
    }

    public function test_konfirmasi_keluar_mengakhiri_sesi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, self::STUDENT)
                ->waitForText('Halo, Earliyanza!')
                ->click('#profileBtn')
                ->waitFor('#profileMenu.open')
                ->click('#profileMenu button[type=submit]')
                ->waitFor('#logoutDialog .dialog')
                ->click('#logoutDialog [data-ok]')
                ->waitForText('Anda berhasil keluar dari akun.')
                ->assertPathIs('/login')
                ->assertGuest();
        });
    }

    public function test_admin_masuk_ke_dashboard_dengan_log_audit(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, self::ADMIN)
                ->waitForLocation('/admin/dashboard')
                ->assertSee('Dashboard Admin')
                ->assertSee('Aktivitas Terbaru')
                ->assertSee('Lihat Semua Catatan Audit');
        });
    }
}
