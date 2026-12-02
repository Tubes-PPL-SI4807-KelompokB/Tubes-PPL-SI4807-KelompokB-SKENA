<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function user_can_access_review_page()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('reviews.index'));

        $response->assertStatus(200);
    }

    public function guest_cannot_access_review_page()
    {
        $response = $this->get(route('reviews.index'));

        $response->assertRedirect(route('login'));
    }

    public function rating_must_be_between_one_and_five()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('reviews.store'), [
                'order_id' => 999999,
                'rating' => 6,
                'comment' => 'Testing rating',
            ]);

        $response->assertSessionHasErrors([
            'order_id',
            'rating',
        ]);
    }

    public function review_model_can_be_created()
    {
        $this->assertTrue(class_exists(Review::class));
    }

    public function order_model_has_review_relation()
    {
        $order = new Order();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasOne::class,
            $order->review()
        );
    }
}
