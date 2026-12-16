<?php

namespace Tests\Feature;

use App\Models\Notification;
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

    private function makeOrder(string $status = Order::SELESAI, string $title = 'Desain PPT Sidang'): Order
    {
        $category = ServiceCategory::firstOrCreate(['nama_kategori' => 'Desain'], ['deskripsi' => 'Desain PPT']);
        $service = Service::create([
            'provider_id' => $this->provider->id, 'category_id' => $category->id, 'judul' => $title,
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

    private function makeReview(Order $order, int $rating, string $comment = 'Ulasan', string $status = Review::TAMPIL): Review
    {
        return Review::create([
            'order_id' => $order->id, 'reviewer_id' => $this->seeker->id, 'reviewed_user_id' => $this->provider->id,
            'rating' => $rating, 'comment' => $comment, 'status' => $status,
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
            ->assertSessionHasErrorsIn('review', ['order_id', 'rating']);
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
    public function new_review_is_visible_and_notifies_provider(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->seeker)
            ->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 4, 'comment' => 'Bagus']);

        $this->assertSame(Review::TAMPIL, Review::sole()->status);
        $notif = Notification::where('user_id', $this->provider->id)->sole();
        $this->assertSame('review', $notif->type);
        $this->assertSame(route('reviews.index', ['tab' => 'diterima']), $notif->url);
    }

    #[Test]
    public function order_cannot_be_reviewed_twice(): void
    {
        $order = $this->makeOrder();
        $this->makeReview($order, 5);

        $this->actingAs($this->seeker)
            ->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 3])
            ->assertSessionHas('error');

        $this->assertSame(1, Review::count());
    }

    #[Test]
    public function pending_order_and_written_review_shown_on_my_tab(): void
    {
        $reviewed = $this->makeOrder();
        $this->makeReview($reviewed, 5, 'Rapi sekali');
        $this->makeOrder(Order::SELESAI, 'Tutor SQL');

        $this->actingAs($this->seeker)->get(route('reviews.index'))
            ->assertOk()
            ->assertSee('1 pesanan belum kamu ulas')
            ->assertSee('Tutor SQL')
            ->assertSee('Rapi sekali');
    }

    #[Test]
    public function received_tab_shows_average_and_star_filter(): void
    {
        $this->makeReview($this->makeOrder(), 5, 'Mantap');
        $this->makeReview($this->makeOrder(Order::SELESAI, 'Tutor SQL'), 4, 'Cukup baik');

        $this->actingAs($this->provider)->get(route('reviews.index', ['tab' => 'diterima']))
            ->assertOk()
            ->assertSee('4,5')
            ->assertSee('2 ulasan dari 2 pesanan selesai')
            ->assertSee('Mantap')->assertSee('Cukup baik');

        $this->actingAs($this->provider)->get(route('reviews.index', ['tab' => 'diterima', 'bintang' => 4]))
            ->assertSee('Cukup baik')->assertDontSee('Mantap');
    }

    #[Test]
    public function hidden_review_not_counted_in_received(): void
    {
        $this->makeReview($this->makeOrder(), 1, 'Disembunyikan admin', Review::DISEMBUNYIKAN);

        $this->actingAs($this->provider)->get(route('reviews.index', ['tab' => 'diterima']))
            ->assertSee('Belum ada ulasan diterima')
            ->assertDontSee('Disembunyikan admin');
    }

    #[Test]
    public function reviewer_can_update_and_delete_own_review(): void
    {
        $review = $this->makeReview($this->makeOrder(), 5);

        $this->actingAs($this->seeker)->put(route('reviews.update', $review), ['rating' => 3, 'comment' => 'Diubah'])
            ->assertRedirect(route('reviews.index'))->assertSessionHas('success');
        $this->assertSame(3, $review->fresh()->rating);

        $this->actingAs($this->seeker)->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('reviews.index'));
        $this->assertModelMissing($review);
    }

    #[Test]
    public function others_cannot_update_or_delete_review(): void
    {
        $review = $this->makeReview($this->makeOrder(), 5);

        $this->actingAs($this->provider)->put(route('reviews.update', $review), ['rating' => 1])->assertForbidden();
        $this->actingAs($this->provider)->delete(route('reviews.destroy', $review))->assertForbidden();
        $this->assertSame(5, $review->fresh()->rating);
    }

    #[Test]
    public function invalid_rating_reopens_modal_with_error(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->seeker)->from(route('reviews.index'))
            ->post(route('reviews.store'), ['order_id' => $order->id, 'rating' => 0])
            ->assertSessionHasErrorsIn('review', ['rating']);

        $this->actingAs($this->seeker)->get(route('reviews.index'))->assertSee('Pilih rating 1 sampai 5 bintang.');
    }

    #[Test]
    public function seeder_reviews_completed_orders(): void
    {
        $order = $this->makeOrder();
        $this->seed(\Database\Seeders\ReviewSeeder::class);
        $this->seed(\Database\Seeders\ReviewSeeder::class);

        $review = Review::sole();
        $this->assertSame($order->id, $review->order_id);
        $this->assertSame($this->provider->id, $review->reviewed_user_id);
    }

    #[Test]
    public function order_model_has_review_relation(): void
    {
        $this->assertInstanceOf(HasOne::class, (new Order())->review());
    }
}
