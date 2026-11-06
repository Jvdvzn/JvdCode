<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistAndReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create([
            'stock' => 5,
            'category_id' => Category::factory()->create()->id,
            'is_active' => true,
        ]);

        $this->user = User::factory()->create();
    }

    /* ------------------------------------------------------------
       Wishlist
       ------------------------------------------------------------ */

    public function test_a_customer_can_add_a_product_to_the_wishlist(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('wishlist.toggle', $this->product->id))
            ->assertOk()
            ->assertJson(['added' => true, 'count' => 1]);
    }

    public function test_toggling_twice_removes_the_product(): void
    {
        $this->actingAs($this->user);
        $this->postJson(route('wishlist.toggle', $this->product->id))->assertJson(['added' => true]);
        $this->postJson(route('wishlist.toggle', $this->product->id))->assertJson(['added' => false, 'count' => 0]);
    }

    public function test_a_guest_cannot_use_the_wishlist(): void
    {
        $this->post(route('wishlist.toggle', $this->product->id))->assertRedirect(route('login'));
    }

    public function test_the_wishlist_page_lists_the_saved_products(): void
    {
        $this->actingAs($this->user)->post(route('wishlist.toggle', $this->product->id));

        $this->actingAs($this->user)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($this->product->name);
    }

    public function test_one_customers_wishlist_is_not_another_customers(): void
    {
        $this->actingAs($this->user)->post(route('wishlist.toggle', $this->product->id));

        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertDontSee($this->product->name);
    }

    /* ------------------------------------------------------------
       Reviews
       ------------------------------------------------------------ */

    public function test_a_signed_in_customer_can_submit_a_review(): void
    {
        $this->actingAs($this->user)
            ->post(route('product.reviews.store', $this->product), [
                'rating' => 5,
                'title' => 'کیفیت عالی',
                'body' => 'فریم سبک و خوش‌دست است.',
            ])
            ->assertRedirect();

        $review = ProductReview::query()->first();

        $this->assertNotNull($review);
        $this->assertSame(5, $review->rating);
        $this->assertSame($this->user->id, $review->user_id);
        $this->assertSame(ReviewStatus::Pending, $review->status, 'Reviews wait for moderation.');
    }

    public function test_a_pending_review_does_not_change_the_public_rating(): void
    {
        $this->actingAs($this->user)
            ->post(route('product.reviews.store', $this->product), ['rating' => 5]);

        $this->assertSame(0.0, (float) $this->product->fresh()->rating_avg);
        $this->assertSame(0, (int) $this->product->fresh()->rating_count);
    }

    public function test_a_guest_cannot_submit_a_review(): void
    {
        $this->post(route('product.reviews.store', $this->product), ['rating' => 5])
            ->assertRedirect(route('login'));

        $this->assertSame(0, ProductReview::query()->count());
    }

    public function test_a_rating_outside_one_to_five_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->post(route('product.reviews.store', $this->product), ['rating' => 9])
            ->assertSessionHasErrors('rating');

        $this->assertSame(0, ProductReview::query()->count());
    }

    public function test_the_same_customer_cannot_review_a_product_twice(): void
    {
        $this->actingAs($this->user);
        $this->post(route('product.reviews.store', $this->product), ['rating' => 4]);

        $this->post(route('product.reviews.store', $this->product), ['rating' => 5])
            ->assertSessionHasErrors('review');

        $this->assertSame(1, ProductReview::query()->count());
    }

    public function test_an_approved_review_appears_on_the_product_page(): void
    {
        ProductReview::create([
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'rating' => 5,
            'title' => 'نظر تاییدشده',
            'body' => 'متن نظر',
            'status' => ReviewStatus::Approved,
        ]);

        $this->product->update(['rating_avg' => 5.0, 'rating_count' => 1]);

        $this->get(route('product.show', $this->product->slug))
            ->assertOk()
            ->assertSee('نظر تاییدشده');
    }

    public function test_a_pending_review_is_hidden_from_the_product_page(): void
    {
        ProductReview::create([
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'rating' => 5,
            'title' => 'نظر در انتظار',
            'status' => ReviewStatus::Pending,
        ]);

        $this->get(route('product.show', $this->product->slug))
            ->assertOk()
            ->assertDontSee('نظر در انتظار');
    }

    /* ------------------------------------------------------------
       Newsletter
       ------------------------------------------------------------ */

    public function test_a_visitor_can_subscribe_to_the_newsletter(): void
    {
        $this->postJson(route('newsletter.subscribe'), ['email' => 'reader@example.com'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'reader@example.com',
            'status' => 'subscribed',
        ]);
    }

    public function test_subscribing_twice_keeps_a_single_row(): void
    {
        $this->postJson(route('newsletter.subscribe'), ['email' => 'reader@example.com']);
        $this->postJson(route('newsletter.subscribe'), ['email' => 'reader@example.com']);

        $this->assertSame(1, NewsletterSubscriber::query()->count());
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        $this->postJson(route('newsletter.subscribe'), ['email' => 'not-an-email'])
            ->assertStatus(422);

        $this->assertSame(0, NewsletterSubscriber::query()->count());
    }
}
