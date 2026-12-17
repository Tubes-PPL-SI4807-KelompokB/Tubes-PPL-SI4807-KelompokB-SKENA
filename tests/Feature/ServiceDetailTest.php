<?php

namespace Tests\Feature;

use App\Models\ModerasiKonten;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** FR-26 – detail jasa. */
class ServiceDetailTest extends TestCase
{
    use RefreshDatabase;

    private function service(): Service
    {
        $provider = User::create(['name' => 'Nadia', 'email' => 'n@student.test', 'password' => 'password123']);

        return Service::create([
            'provider_id' => $provider->id, 'category_id' => ServiceCategory::create(['nama_kategori' => 'Desain'])->id,
            'judul' => 'Desain Poster', 'deskripsi' => 'Poster acara kampus.', 'harga' => 25000, 'durasi' => '1 hari', 'status' => 'aktif',
        ]);
    }

    #[Test]
    public function tamu_melihat_detail_jasa_aktif(): void
    {
        $this->get(route('services.show', $this->service()))
            ->assertOk()
            ->assertSee('Desain Poster')
            ->assertSee('Rp25.000')
            ->assertSee('Belum ada ulasan')
            ->assertSee('Ajukan Request');
    }

    #[Test]
    public function jasa_nonaktif_atau_termoderasi_tidak_bisa_dibuka(): void
    {
        $service = $this->service();
        $service->update(['status' => 'nonaktif']);
        $this->get(route('services.show', $service))->assertNotFound();

        $service->update(['status' => 'aktif']);
        ModerasiKonten::create([
            'moderator_id' => $service->provider_id, 'content_type' => 'service', 'content_id' => $service->id,
            'status' => 'disembunyikan', 'action' => 'sembunyikan', 'moderated_at' => now(),
        ]);
        $this->get(route('services.show', $service))->assertNotFound();
    }
}
