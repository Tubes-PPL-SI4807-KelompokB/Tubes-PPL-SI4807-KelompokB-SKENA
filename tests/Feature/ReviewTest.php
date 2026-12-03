<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ReviewTest – PBI-16 Manajemen Review dan Rating (FR-22)
 */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $seeker;
    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seeker = $this->makeUser('pencari');
        $this->provider = $this->makeUser('penyedia');
    }

    private function makeUser(string $key): User
    {
        return User::create([
            'name' => ucfirst($key), 'email' => "{$key}@student.telkomuniversity.ac.id", 'password' => 'password123',
            'email_verified_at' => now(), 'student_verification_status' => 'verified',
        ]);
    }

    private function makeOrder(string $status = Order::SELESAI): Order
    {
        $category = ServiceCategory::create(['nama_kategori' => 'Desain', 'deskripsi' => 'Desain PPT']);
        $service = Service::create([
            'provider_id' => $this->provider->id, 'category_id' => $category->id, 'judul' => 'Desain PPT Sidang',
            'deskripsi' => 'Maksimal 15 slide.', 'harga' => 20000, 'durasi' => '2 hari', 'status' => 'aktif',
        ]);
        $request = ServiceRequest::create([
            'seeker_id' => $this->seeker->id, 'service_id' => $service->id,
            'kebutuhan' => 'Desain ulang 15 slide.', 'tanggal' => now()->addDays(3)->toDateString(), 'status' => 'diterima',
        ]);

        return Order::create([
            'request_id' => $request->id, 'seeker_id' => $this->seeker->id, 'service_id' => $service->id,
            'harga_final' => 20000, 'status' => $status,
        ]);
    }

    #[Test]
    public function user_can_access_review_page(): void
    {
        $this->makeOrder();

        $this->actingAs($this->seeker)->get(route('reviews.index'))
            ->assertOk()
            ->assertSee('Desain PPT Sidang');
    }

    #[Test]
    public function guest_cannot_access_review_page(): void
    {
        $this->get(route('reviews.index'))->assertRedirect(route('login'));
    }

    #[Test]
    public function rating_must_be_between_one_and_five(): void
    {
        $this->actingAs($this->seeker)
            ->post(route('reviews.store'), ['order_id' => 999999, 'rating' => 6, 'comment' => 'Testing rating'])
            ->assertSessionHasErrors(['order_id', 'rating']);
    }

    #[Test]
    public function seeker_can_review_completed_order_and_provider_receives_it(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->seeker)
            ->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 5, 'comment' => 'Rapi dan cepat'])
            ->assertRedirect(route('reviews.index'));

        $review = Review::sole();
        $this->assertSame($this->seeker->id, $review->reviewer_id);
        $this->assertSame($this->provider->id, $review->reviewed_user_id);
        $this->assertSame(5, (int) $review->rating);
    }

    #[Test]
    public function order_not_completed_cannot_be_reviewed(): void
    {
        $order = $this->makeOrder(Order::DIKERJAKAN);

        $this->actingAs($this->seeker)
            ->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 4])
            ->assertNotFound();

        $this->assertSame(0, Review::count());
    }

    #[Test]
    public function order_model_has_review_relation(): void
    {
        $this->assertInstanceOf(HasOne::class, (new Order())->review());
    }
}
