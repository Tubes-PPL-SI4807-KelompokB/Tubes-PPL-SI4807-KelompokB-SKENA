<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FavoriteTest – PBI-07
 */
class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeUser('owner');
        $this->other = $this->makeUser('other');
        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Jasa desain']);
        $this->service = Service::create([
            'provider_id' => $this->other->id,
            'category_id' => $category->id,
            'judul' => 'Desain PPT Sidang',
            'deskripsi' => 'Desain presentasi rapi',
            'harga' => 20000,
            'durasi' => '2 hari',
            'status' => 'aktif',
        ]);
    }

    private function makeUser(string $key): User
    {
        return User::create([
            'name' => ucfirst($key),
            'email' => "{$key}@student.telkomuniversity.ac.id",
            'password' => 'password123',
            'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);
    }

    public function test_guest_cannot_access_favorites(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));
    }

    public function test_owner_can_store_update_and_delete_favorite(): void
    {
        $this->actingAs($this->owner)->post(route('favorites.store'), [
            'service_id' => $this->service->id,
            'note' => 'Untuk presentasi UKM',
        ])->assertRedirect(route('favorites.index'));

        $favorite = Favorite::firstOrFail();
        $this->actingAs($this->owner)->patch(route('favorites.update', $favorite), [
            'note' => 'Catatan diperbarui',
        ])->assertRedirect(route('favorites.index'));
        $this->assertDatabaseHas('favorites', ['id' => $favorite->id, 'note' => 'Catatan diperbarui']);

        $this->actingAs($this->owner)->delete(route('favorites.destroy', $favorite))
            ->assertRedirect(route('favorites.index'));
        $this->assertDatabaseMissing('favorites', ['id' => $favorite->id]);
    }

    public function test_catalog_can_add_a_service_to_the_users_wishlist(): void
    {
        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Simpan ' . $this->service->judul . ' ke wishlist');

        $this->actingAs($this->owner)->post(route('favorites.store'), [
            'service_id' => $this->service->id,
        ])->assertRedirect(route('favorites.index'));

        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->owner->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertSee('Hapus ' . $this->service->judul . ' dari wishlist');
    }

    public function test_duplicate_and_other_user_actions_are_rejected(): void
    {
        $favorite = Favorite::create([
            'user_id' => $this->owner->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAs($this->owner)->post(route('favorites.store'), [
            'service_id' => $this->service->id,
        ])->assertSessionHasErrorsIn('favorite', 'service_id');

        $this->actingAs($this->other)->patch(route('favorites.update', $favorite), ['note' => 'Tidak boleh'])
            ->assertForbidden();
        $this->actingAs($this->other)->delete(route('favorites.destroy', $favorite))
            ->assertForbidden();
    }

    public function test_wishlist_list_is_private_and_can_be_filtered(): void
    {
        Favorite::create([
            'user_id' => $this->owner->id,
            'service_id' => $this->service->id,
            'note' => 'Catatan saya',
        ]);
        Favorite::create([
            'user_id' => $this->other->id,
            'service_id' => $this->service->id,
            'note' => 'Catatan privat',
        ]);

        $this->actingAs($this->owner)->get(route('favorites.index', ['q' => 'PPT']))
            ->assertOk()
            ->assertSee('Desain PPT Sidang')
            ->assertSee('Catatan saya')
            ->assertDontSee('Catatan privat');

        $this->actingAs($this->owner)->get(route('favorites.index', ['q' => 'tidak-ada']))
            ->assertSee('Wishlist masih kosong');
    }
}
