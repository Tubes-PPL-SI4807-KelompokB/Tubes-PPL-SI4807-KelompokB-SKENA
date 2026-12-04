<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PortfolioTest – PBI-06 Manajemen Portfolio (FR-12)
 */
class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->makeUser('penyedia');
        $this->service = $this->makeService($this->owner, 'Desain PPT Sidang');
    }

    private function makeUser(string $key, string $status = 'verified'): User
    {
        return User::create([
            'name' => ucfirst($key), 'email' => "{$key}@student.telkomuniversity.ac.id", 'password' => 'password123',
            'email_verified_at' => now(), 'student_verification_status' => $status,
        ]);
    }

    private function makeService(User $user, string $title): Service
    {
        $category = ServiceCategory::firstOrCreate(['nama_kategori' => 'Desain'], ['deskripsi' => 'Desain']);

        return Service::create([
            'provider_id' => $user->id, 'category_id' => $category->id, 'judul' => $title,
            'deskripsi' => 'Contoh', 'harga' => 20000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);
    }

    private function makePortfolio(array $o = []): Portfolio
    {
        return Portfolio::create(array_merge([
            'service_id' => $this->service->id, 'title' => 'Slide Sidang Skripsi',
            'external_url' => 'https://drive.google.com/x', 'status' => Portfolio::TAMPIL,
        ], $o));
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'title' => 'Pitch Deck Lomba', 'description' => '12 slide', 'service_id' => $this->service->id,
            'kind' => 'tautan', 'external_url' => 'https://canva.com/deck', 'visible' => 1,
        ], $o);
    }

    #[Test]
    public function guest_is_redirected_to_login(): void
    {
        $this->get(route('portfolios.index'))->assertRedirect(route('login'));
    }

    #[Test]
    public function empty_state_when_no_portfolio(): void
    {
        $this->actingAs($this->owner)->get(route('portfolios.index'))
            ->assertOk()->assertSee('Belum ada portofolio');
    }

    #[Test]
    public function list_shows_only_own_portfolios_with_counts(): void
    {
        $this->makePortfolio();
        $this->makePortfolio(['title' => 'Poster Seminar', 'status' => Portfolio::DISEMBUNYIKAN]);
        $other = $this->makeService($this->makeUser('lain'), 'Jasa Orang Lain');
        $this->makePortfolio(['service_id' => $other->id, 'title' => 'Bukan Milikku']);

        $this->actingAs($this->owner)->get(route('portfolios.index'))
            ->assertOk()
            ->assertSee('2 portofolio · 1 tampil')
            ->assertSee('Slide Sidang Skripsi')->assertSee('Poster Seminar')
            ->assertDontSee('Bukan Milikku');
    }

    #[Test]
    public function filter_and_search(): void
    {
        $this->makePortfolio();
        $this->makePortfolio(['title' => 'Poster Seminar', 'status' => Portfolio::DISEMBUNYIKAN]);

        $this->actingAs($this->owner)->get(route('portfolios.index', ['status' => 'disembunyikan']))
            ->assertSee('Poster Seminar')->assertDontSee('Slide Sidang Skripsi');
        $this->actingAs($this->owner)->get(route('portfolios.index', ['q' => 'slide']))
            ->assertSee('Slide Sidang Skripsi')->assertDontSee('Poster Seminar');
        $this->actingAs($this->owner)->get(route('portfolios.index', ['q' => 'zzz']))
            ->assertSee('Tidak ada portofolio yang cocok');
    }

    #[Test]
    public function create_page_shows_own_services(): void
    {
        $this->makeService($this->makeUser('lain'), 'Jasa Orang Lain');

        $this->actingAs($this->owner)->get(route('portfolios.create'))
            ->assertOk()->assertSee('Desain PPT Sidang')->assertDontSee('Jasa Orang Lain');
    }

    #[Test]
    public function create_page_asks_for_service_first_when_none(): void
    {
        $this->actingAs($this->makeUser('baru'))->get(route('portfolios.create'))
            ->assertOk()->assertSee('Buat jasa dulu');
    }

    #[Test]
    public function store_link_portfolio(): void
    {
        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload())
            ->assertRedirect(route('portfolios.index'))
            ->assertSessionHas('success', 'Portofolio "Pitch Deck Lomba" berhasil disimpan');

        $p = Portfolio::sole();
        $this->assertSame('https://canva.com/deck', $p->external_url);
        $this->assertNull($p->file_path);
        $this->assertSame(Portfolio::TAMPIL, $p->status);
    }

    #[Test]
    public function store_file_portfolio_hidden(): void
    {
        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload([
            'kind' => 'berkas', 'external_url' => null, 'visible' => 0,
            'file' => UploadedFile::fake()->create('slide.pdf', 500, 'application/pdf'),
        ]))->assertRedirect(route('portfolios.index'));

        $p = Portfolio::sole();
        Storage::disk('public')->assertExists($p->file_path);
        $this->assertNull($p->external_url);
        $this->assertSame(Portfolio::DISEMBUNYIKAN, $p->status);
        $this->assertSame('berkas', $p->kind);
    }

    #[Test]
    public function validation_errors(): void
    {
        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload([
            'title' => '', 'kind' => 'tautan', 'external_url' => 'javascript:alert(1)',
        ]))->assertSessionHasErrors(['title', 'external_url']);

        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload([
            'kind' => 'berkas', 'file' => UploadedFile::fake()->create('video.mov', 20000),
        ]))->assertSessionHasErrors(['file']);

        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload(['kind' => 'berkas']))
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, Portfolio::count());
    }

    #[Test]
    public function cannot_attach_portfolio_to_someone_elses_service(): void
    {
        $other = $this->makeService($this->makeUser('lain'), 'Jasa Orang Lain');

        $this->actingAs($this->owner)->post(route('portfolios.store'), $this->payload(['service_id' => $other->id]))
            ->assertSessionHasErrors(['service_id']);
        $this->assertSame(0, Portfolio::count());
    }

    #[Test]
    public function update_switches_file_to_link_and_deletes_old_file(): void
    {
        $old = UploadedFile::fake()->create('lama.pdf', 10)->store('portfolios', 'public');
        $p = $this->makePortfolio(['file_path' => $old, 'external_url' => null]);

        $this->actingAs($this->owner)->put(route('portfolios.update', $p), $this->payload(['title' => 'Judul Baru']))
            ->assertRedirect(route('portfolios.index'));

        $p->refresh();
        $this->assertSame('Judul Baru', $p->title);
        $this->assertSame('https://canva.com/deck', $p->external_url);
        $this->assertNull($p->file_path);
        Storage::disk('public')->assertMissing($old);
    }

    #[Test]
    public function update_keeps_existing_file_when_none_uploaded(): void
    {
        $old = UploadedFile::fake()->create('lama.pdf', 10)->store('portfolios', 'public');
        $p = $this->makePortfolio(['file_path' => $old, 'external_url' => null]);

        $this->actingAs($this->owner)->put(route('portfolios.update', $p), $this->payload(['kind' => 'berkas', 'external_url' => null]))
            ->assertSessionHasNoErrors();

        $this->assertSame($old, $p->fresh()->file_path);
        Storage::disk('public')->assertExists($old);
    }

    #[Test]
    public function toggle_status(): void
    {
        $p = $this->makePortfolio();

        $this->actingAs($this->owner)->patch(route('portfolios.status', $p))->assertSessionHas('success');
        $this->assertSame(Portfolio::DISEMBUNYIKAN, $p->fresh()->status);

        $this->actingAs($this->owner)->patch(route('portfolios.status', $p));
        $this->assertSame(Portfolio::TAMPIL, $p->fresh()->status);
    }

    #[Test]
    public function destroy_removes_portfolio_and_file(): void
    {
        $path = UploadedFile::fake()->create('bukti.pdf', 10)->store('portfolios', 'public');
        $p = $this->makePortfolio(['file_path' => $path, 'external_url' => null]);

        $this->actingAs($this->owner)->delete(route('portfolios.destroy', $p))
            ->assertRedirect(route('portfolios.index'))
            ->assertSessionHas('success', 'Portofolio "Slide Sidang Skripsi" berhasil dihapus');

        $this->assertModelMissing($p);
        Storage::disk('public')->assertMissing($path);
    }

    #[Test]
    public function others_cannot_edit_toggle_or_delete(): void
    {
        $p = $this->makePortfolio();
        $intruder = $this->makeUser('lain');

        $this->actingAs($intruder)->get(route('portfolios.edit', $p))->assertForbidden();
        $this->actingAs($intruder)->put(route('portfolios.update', $p), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->patch(route('portfolios.status', $p))->assertForbidden();
        $this->actingAs($intruder)->delete(route('portfolios.destroy', $p))->assertForbidden();
        $this->assertModelExists($p);
    }

    #[Test]
    public function unverified_student_cannot_add_portfolio(): void
    {
        $pending = $this->makeUser('pending', 'pending');

        $this->actingAs($pending)->post(route('portfolios.store'), $this->payload())->assertRedirect();
        $this->assertSame(0, Portfolio::count());
    }

    #[Test]
    public function update_replaces_file_and_deletes_old_one_after_saving(): void
    {
        $old = UploadedFile::fake()->create('lama.pdf', 10)->store('portfolios', 'public');
        $p = $this->makePortfolio(['file_path' => $old, 'external_url' => null]);

        $this->actingAs($this->owner)->put(route('portfolios.update', $p), $this->payload([
            'kind' => 'berkas', 'external_url' => null, 'file' => UploadedFile::fake()->image('baru.png'),
        ]))->assertSessionHasNoErrors();

        $new = $p->fresh()->file_path;
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertExists($new);
        Storage::disk('public')->assertMissing($old);
    }

    #[Test]
    public function failed_save_keeps_old_file_and_discards_new_upload(): void
    {
        $old = UploadedFile::fake()->create('lama.pdf', 10)->store('portfolios', 'public');
        $p = $this->makePortfolio(['file_path' => $old, 'external_url' => null]);
        Portfolio::saving(fn () => throw new \RuntimeException('Database tidak tersedia'));

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->owner)->put(route('portfolios.update', $p), $this->payload([
                'kind' => 'berkas', 'external_url' => null, 'file' => UploadedFile::fake()->image('baru.png'),
            ]));
            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Database tidak tersedia', $e->getMessage());
        }

        $this->assertSame($old, $p->fresh()->file_path);
        Storage::disk('public')->assertExists($old);
        $this->assertSame([$old], Storage::disk('public')->files('portfolios'));
    }

    #[Test]
    public function unverified_student_cannot_delete_portfolio(): void
    {
        $pending = $this->makeUser('pending', 'pending');
        $p = $this->makePortfolio(['service_id' => $this->makeService($pending, 'Jasa Pending')->id]);

        $this->actingAs($pending)->delete(route('portfolios.destroy', $p))->assertRedirect();
        $this->assertModelExists($p);
    }

    #[Test]
    public function policy_accepts_owner_when_provider_id_is_string(): void
    {
        $p = $this->makePortfolio()->load('service');
        $p->service->setRawAttributes(array_merge($p->service->getAttributes(), ['provider_id' => (string) $this->owner->id]));

        $this->assertIsString($p->service->provider_id);
        $this->assertTrue((new \App\Policies\PortfolioPolicy())->update($this->owner, $p));
        $this->assertFalse((new \App\Policies\PortfolioPolicy())->update($this->makeUser('lain'), $p));
    }

    #[Test]
    public function seeder_adds_samples_for_seeded_services(): void
    {
        $this->makeService($this->owner, 'Desain presentasi (PPT)');
        $this->seed(\Database\Seeders\PortfolioSeeder::class);
        $this->seed(\Database\Seeders\PortfolioSeeder::class);

        $this->assertSame(2, Portfolio::count());
    }
}
