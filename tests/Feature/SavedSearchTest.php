<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\SavedSearch;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SavedSearchTest – PBI-08
 */
class SavedSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@student.telkomuniversity.ac.id',
            'password' => 'password123', 'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);
        $this->other = User::create([
            'name' => 'Other', 'email' => 'other@student.telkomuniversity.ac.id',
            'password' => 'password123', 'email_verified_at' => now(),
            'student_verification_status' => 'verified',
        ]);
    }

    public function test_guest_cannot_access_saved_searches(): void
    {
        $this->get(route('saved-searches.index'))->assertRedirect(route('login'));
    }

    public function test_owner_can_store_update_and_delete_saved_search(): void
    {
        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Jasa desain']);

        $this->actingAs($this->owner)->post(route('saved-searches.store'), [
            'name' => 'Pencarian UKM',
            'keyword' => 'PPT',
            'filters' => [
                'category_id' => $category->id,
                'min_price' => 10000,
                'max_price' => 100000,
                'min_rating' => 4,
                'duration' => '2 hari',
            ],
        ])->assertRedirect(route('saved-searches.index'));

        $saved = SavedSearch::firstOrFail();
        $this->assertSame('PPT', $saved->keyword);
        $this->assertSame(4, $saved->filters['min_rating']);

        $this->actingAs($this->owner)->patch(route('saved-searches.update', $saved), [
            'name' => 'Pencarian UKM Baru',
            'keyword' => 'Poster',
            'filters' => ['min_rating' => 5],
        ])->assertRedirect(route('saved-searches.index'));
        $this->assertDatabaseHas('saved_searches', [
            'id' => $saved->id,
            'name' => 'Pencarian UKM Baru',
            'keyword' => 'Poster',
        ]);

        $this->actingAs($this->owner)->delete(route('saved-searches.destroy', $saved))
            ->assertRedirect(route('saved-searches.index'));
        $this->assertDatabaseMissing('saved_searches', ['id' => $saved->id]);
    }

    public function test_saved_search_is_private_and_validation_is_applied(): void
    {
        $saved = SavedSearch::create([
            'user_id' => $this->owner->id,
            'name' => 'Rahasia',
            'keyword' => 'SQL',
            'filters' => ['min_rating' => 4],
        ]);

        $this->actingAs($this->other)->patch(route('saved-searches.update', $saved), [
            'name' => 'Diusahakan',
        ])->assertForbidden();
        $this->actingAs($this->other)->delete(route('saved-searches.destroy', $saved))
            ->assertForbidden();

        $this->actingAs($this->owner)->post(route('saved-searches.store'), [
            'name' => '',
            'filters' => ['min_rating' => 9],
        ])->assertSessionHasErrorsIn('savedSearch', ['name', 'filters.min_rating']);
    }

    public function test_saved_search_runs_catalog_with_its_saved_filters(): void
    {
        $category = ServiceCategory::create([
            'nama_kategori' => 'Olah Data & Office',
            'deskripsi' => 'Jasa olah data',
        ]);
        $matchingService = $this->makeService($this->other, $category, 'Bantuan Excel', 20000, '2 hari');
        $unratedService = $this->makeService($this->owner, $category, 'Excel konsultasi', 25000, '2 hari');

        $request = ServiceRequest::create([
            'seeker_id' => $this->owner->id,
            'service_id' => $matchingService->id,
            'kebutuhan' => 'Bantuan olah data Excel',
            'tanggal' => now()->addDays(3)->toDateString(),
            'status' => 'diterima',
        ]);
        $order = Order::create([
            'request_id' => $request->id,
            'seeker_id' => $this->owner->id,
            'service_id' => $matchingService->id,
            'harga_final' => 20000,
            'status' => Order::SELESAI,
        ]);
        Review::create([
            'order_id' => $order->id,
            'reviewer_id' => $this->owner->id,
            'reviewed_user_id' => $this->other->id,
            'rating' => 5,
            'comment' => 'Hasilnya baik',
            'status' => Review::TAMPIL,
        ]);

        $savedSearch = SavedSearch::create([
            'user_id' => $this->owner->id,
            'name' => 'Excel berkualitas',
            'keyword' => 'Excel',
            'filters' => [
                'category_id' => $category->id,
                'min_price' => 10000,
                'max_price' => 50000,
                'min_rating' => 4,
                'duration' => '2 hari',
            ],
        ]);
        $searchParams = [
            'q' => $savedSearch->keyword,
            'kategori_id' => $savedSearch->filters['category_id'],
            'harga_min' => $savedSearch->filters['min_price'],
            'harga_max' => $savedSearch->filters['max_price'],
            'rating_min' => $savedSearch->filters['min_rating'],
            'durasi' => $savedSearch->filters['duration'],
        ];

        $this->actingAs($this->owner)
            ->get(route('saved-searches.index'))
            ->assertOk()
            ->assertSee(route('home', $searchParams));

        $this->actingAs($this->owner)
            ->get(route('home', $searchParams))
            ->assertOk()
            ->assertSee($matchingService->judul)
            ->assertDontSee($unratedService->judul)
            ->assertSee('Filter diterapkan:');
    }

    public function test_saved_search_list_is_private_and_searchable(): void
    {
        SavedSearch::create([
            'user_id' => $this->owner->id,
            'name' => 'Tutor SQL murah',
            'keyword' => 'SQL',
        ]);
        SavedSearch::create([
            'user_id' => $this->other->id,
            'name' => 'Pencarian privat',
            'keyword' => 'Rahasia',
        ]);

        $this->actingAs($this->owner)->get(route('saved-searches.index', ['q' => 'Tutor']))
            ->assertOk()
            ->assertSee('Tutor SQL murah')
            ->assertDontSee('Pencarian privat');
    }

    private function makeService(User $provider, ServiceCategory $category, string $title, int $price, string $duration): Service
    {
        return Service::create([
            'provider_id' => $provider->id,
            'category_id' => $category->id,
            'judul' => $title,
            'deskripsi' => 'Jasa bantuan mahasiswa',
            'harga' => $price,
            'durasi' => $duration,
            'status' => 'aktif',
        ]);
    }
}
