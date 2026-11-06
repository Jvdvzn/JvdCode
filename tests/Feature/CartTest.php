<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The HTTP tests below cover one request each. Multi-step cart behaviour
 * (accumulating adds, merging a guest cart on login) is exercised against
 * CartService directly, because the test session driver does not carry a
 * session id across separate requests.
 */
class CartTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::factory()->create();

        $this->product = Product::factory()->create([
            'name' => 'عینک تست سبد',
            'price' => 2_000_000,
            'stock' => 5,
            'category_id' => $category->id,
            'is_active' => true,
        ]);
    }

    /* ------------------------------------------------------------
       HTTP layer
       ------------------------------------------------------------ */

    public function test_a_guest_can_add_a_product_to_the_cart(): void
    {
        $this->postJson(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJson(['success' => true, 'count' => 2])
            ->assertJsonPath('subtotal', 4_000_000);
    }

    public function test_the_price_is_always_taken_from_the_catalogue_not_the_request(): void
    {
        $response = $this->postJson(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price' => 1, // ignored, never trusted
        ]);

        $response->assertOk()->assertJsonPath('subtotal', 2_000_000);
    }

    public function test_the_quantity_cannot_exceed_available_stock(): void
    {
        $this->postJson(route('cart.add'), [
            'product_id' => $this->product->id,
            'quantity' => 99,
        ])->assertStatus(422);
    }

    public function test_an_out_of_stock_product_cannot_be_added(): void
    {
        $this->product->update(['stock' => 0]);

        $this->postJson(route('cart.add'), ['product_id' => $this->product->id])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_an_inactive_product_cannot_be_added(): void
    {
        $this->product->update(['is_active' => false]);

        $this->postJson(route('cart.add'), ['product_id' => $this->product->id])
            ->assertStatus(422);
    }

    public function test_a_variant_product_requires_a_variant_choice(): void
    {
        $product = Product::factory()->create([
            'stock' => 0,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        $black = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'مشکی', 'stock' => 3]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'قهوه‌ای', 'stock' => 3]);

        // No variant given, but several exist: the customer must choose.
        $this->postJson(route('cart.add'), ['product_id' => $product->id])->assertStatus(422);

        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $black->id,
        ])->assertOk();
    }

    public function test_a_variant_must_belong_to_the_product(): void
    {
        $other = Product::factory()->create([
            'stock' => 0,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        $foreignVariant = ProductVariant::factory()->create(['product_id' => $other->id, 'stock' => 4]);

        $this->postJson(route('cart.add'), [
            'product_id' => $this->product->id,
            'variant_id' => $foreignVariant->id,
        ])->assertStatus(422);
    }

    public function test_a_cart_line_from_another_cart_cannot_be_modified(): void
    {
        $this->postJson(route('cart.add'), ['product_id' => $this->product->id, 'quantity' => 1])->assertOk();

        // A cart belonging to a different session, with its own line.
        $foreignCart = Cart::create(['session_id' => 'someone-elses-session']);

        $foreignItem = $foreignCart->items()->create([
            'product_id' => $this->product->id,
            'quantity' => 1,
            'unit_price' => 2_000_000,
        ]);

        $this->patch(route('cart.update', $foreignItem), ['quantity' => 5])->assertNotFound();
        $this->delete(route('cart.remove', $foreignItem))->assertNotFound();

        $this->assertSame(1, $foreignItem->fresh()->quantity);
    }

    public function test_the_cart_page_renders_for_an_empty_cart(): void
    {
        $this->get(route('cart.index'))->assertOk()->assertSee('سبد خرید');
    }

    public function test_the_drawer_endpoint_returns_a_cart_payload(): void
    {
        $this->getJson(route('cart.drawer'))
            ->assertOk()
            ->assertJsonStructure(['count', 'subtotal', 'items']);
    }

    /* ------------------------------------------------------------
       Service layer
       ------------------------------------------------------------ */

    public function test_repeated_adds_clamp_to_the_remaining_stock(): void
    {
        $cart = app(CartService::class);

        $cart->add($this->product, null, 4);
        $cart->add($this->product, null, 4);

        // Only one unit was left; the cart must stop at the stock level.
        $this->assertSame(5, $cart->count());
    }

    public function test_quantity_can_be_updated_and_zero_removes_the_line(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->product, null, 2);

        $item = $cart->items()->first();

        $cart->updateQuantity($item->id, 3);
        $this->assertSame(3, $cart->count());

        $cart->updateQuantity($item->id, 0);
        $this->assertSame(0, $cart->count());
    }

    public function test_the_quantity_is_capped_at_the_configured_maximum(): void
    {
        $product = Product::factory()->create([
            'stock' => 500,
            'category_id' => $this->product->category_id,
            'is_active' => true,
        ]);

        $cart = app(CartService::class);
        $cart->add($product, null, 999);

        $this->assertSame(CartService::MAX_QUANTITY, $cart->count());
    }

    public function test_a_guest_cart_is_merged_when_the_customer_signs_in(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // The browser session that was browsing as a guest.
        $sessionId = $this->currentSessionId();

        $guestCart = Cart::create(['session_id' => $sessionId]);
        $guestCart->items()->create([
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_price' => 2_000_000,
        ]);

        $merged = app(CartService::class)->cart();

        $this->assertSame($user->id, $merged->user_id);
        $this->assertSame(2, $merged->items()->sum('quantity'));

        // The guest cart row is gone, and no orphan is left behind.
        $this->assertNull(Cart::query()->where('session_id', $sessionId)->whereNull('user_id')->first());
    }

    public function test_an_existing_user_cart_and_a_guest_cart_are_summed(): void
    {
        $user = User::factory()->create();

        $userCart = Cart::create(['user_id' => $user->id]);
        $userCart->items()->create([
            'product_id' => $this->product->id,
            'quantity' => 1,
            'unit_price' => 2_000_000,
        ]);

        $this->actingAs($user);
        $sessionId = $this->currentSessionId();

        $guestCart = Cart::create(['session_id' => $sessionId]);
        $guestCart->items()->create([
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_price' => 2_000_000,
        ]);

        $cart = app(CartService::class)->cart();

        $this->assertSame(3, $cart->items()->sum('quantity'));
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_the_cart_can_be_cleared(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->product, null, 2);

        $cart->clear();

        $this->assertSame(0, $cart->count());
        $this->assertTrue($cart->isEmpty());
    }

    /** The session id CartService will read for this test process. */
    private function currentSessionId(): string
    {
        $id = session()->getId();

        if ($id === null || $id === '') {
            $id = 'test-session-'.Str::random(16);
            session()->setId($id);
        }

        return $id;
    }
}
