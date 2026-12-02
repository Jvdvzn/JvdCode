<?php

namespace Tests\Feature;

use App\Enums\LensOptionCategory;
use App\Enums\UserRole;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\LensOption;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The storefront offers two purchase paths for a frame: buy it on its own, or
 * configure prescription lenses around it. Both end in the same cart, and the
 * configured line must keep its lens, coating and prescription data all the
 * way into the order.
 */
class GlassesConfiguratorTest extends TestCase
{
    use RefreshDatabase;

    private Product $frame;

    private LensOption $singleVision;

    private LensOption $progressive;

    private LensOption $blueLight;

    private LensOption $standardMaterial;

    private LensOption $thinMaterial;

    private LensOption $antiReflective;

    private LensOption $uvFilter;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::factory()->create();

        $this->frame = Product::factory()->create([
            'name' => 'فریم تست طبی',
            'price' => 1_000_000,
            'stock' => 10,
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->singleVision = $this->lensOption(LensOptionCategory::Type, 'single-vision', 'عدسی تک‌بین', 450_000, [
            'requires_prescription' => true,
        ]);

        $this->progressive = $this->lensOption(LensOptionCategory::Type, 'progressive', 'عدسی پروگرسیو', 1_850_000, [
            'requires_prescription' => true,
            'requires_add' => true,
        ]);

        $this->blueLight = $this->lensOption(LensOptionCategory::Type, 'blue-light', 'عدسی محافظ نور آبی', 650_000);

        $this->standardMaterial = $this->lensOption(LensOptionCategory::Material, 'standard-156', 'عدسی استاندارد', 0);
        $this->thinMaterial = $this->lensOption(LensOptionCategory::Material, 'thin-161', 'عدسی نازک', 180_000);

        $this->antiReflective = $this->lensOption(LensOptionCategory::Coating, 'anti-reflective', 'پوشش ضدانعکاس', 120_000);
        $this->uvFilter = $this->lensOption(LensOptionCategory::Coating, 'uv400', 'فیلتر UV400', 80_000);
    }

    /* ------------------------------------------------------------
       Frame only → cart → checkout
       ------------------------------------------------------------ */

    public function test_the_product_page_offers_both_purchase_paths(): void
    {
        $this->get(route('product.show', $this->frame))
            ->assertOk()
            ->assertSee('ادامه با انتخاب عدسی')
            ->assertSee('خرید فریم به‌تنهایی')
            ->assertSee(route('configurator.start', $this->frame), false);
    }

    public function test_a_frame_bought_on_its_own_enters_the_cart_without_lenses(): void
    {
        $this->post(route('cart.add'), [
            'product_id' => $this->frame->id,
            'quantity' => 1,
        ])->assertRedirect();

        $item = app(CartService::class)->items()->first();

        $this->assertNotNull($item);
        $this->assertFalse($item->hasLenses());
        $this->assertSame(1_000_000, $item->unit_price);
        $this->assertNull($item->configuration);
    }

    public function test_checkout_records_a_frame_only_snapshot_on_the_order(): void
    {
        app(CartService::class)->add($this->frame, null, 1);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());
        $item = $order->items->first();

        $this->assertSame('frame_only', $item->configuration['mode']);
        $this->assertNull($item->configuration['lens']);
        $this->assertSame(1_000_000, $item->configuration['pricing']['line_total']);
    }

    /* ------------------------------------------------------------
       Frame + lenses → wizard → cart → checkout
       ------------------------------------------------------------ */

    public function test_the_wizard_starts_from_the_frame_and_carries_the_selection_between_steps(): void
    {
        $this->post(route('configurator.start', $this->frame), ['quantity' => 1])
            ->assertRedirect(route('configurator.lens', $this->frame));

        $this->get(route('configurator.lens', $this->frame))
            ->assertOk()
            ->assertSee('عدسی تک‌بین');

        $this->post(route('configurator.lens.store', $this->frame), [
            'lens_type_id' => $this->singleVision->id,
        ])->assertRedirect(route('configurator.options', $this->frame));

        $this->get(route('configurator.options', $this->frame))
            ->assertOk()
            ->assertSee('عدسی نازک')
            ->assertSee('پوشش ضدانعکاس');
    }

    public function test_choosing_lenses_and_a_prescription_adds_one_configured_cart_line(): void
    {
        $this->configureToReview();

        $this->get(route('configurator.review', $this->frame))
            ->assertOk()
            ->assertSee('تفکیک قیمت')
            ->assertSee('پوشش ضدانعکاس');

        $this->post(route('configurator.add', $this->frame))
            ->assertRedirect(route('cart.index'));

        $item = app(CartService::class)->items()->first();

        $this->assertNotNull($item);
        $this->assertTrue($item->hasLenses());
        $this->assertSame($this->singleVision->id, $item->lens_type_id);
        $this->assertSame($this->thinMaterial->id, $item->lens_material_id);

        // 1,000,000 frame + 450,000 single vision + 180,000 thin + 120,000 AR
        $this->assertSame(1_750_000, $item->unit_price);
        $this->assertSame('prescription', $item->configuration['mode']);
        $this->assertSame(-1.25, $item->configuration['prescription']['od']['sph']);
        $this->assertSame(450_000, $item->configuration['lens']['type']['price']);
    }

    public function test_the_cart_page_shows_the_configuration_and_an_edit_link(): void
    {
        // A signed-in cart is resolved by user id, so it stays the same one
        // across the separate requests of this test.
        $this->actingAs(User::factory()->create());

        $this->configureToReview();
        $this->post(route('configurator.add', $this->frame));

        $item = app(CartService::class)->items()->first();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('فریم + عدسی طبی')
            ->assertSee('ویرایش عدسی و نسخه')
            ->assertSee(route('configurator.edit', [$this->frame, $item]), false);
    }

    public function test_checkout_stores_the_full_configuration_on_the_order_item(): void
    {
        $this->configureToReview();
        $this->post(route('configurator.add', $this->frame));

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());
        $item = $order->items->first();

        $this->assertSame('prescription', $item->configuration['mode']);
        $this->assertSame('عدسی تک‌بین', $item->configuration['lens']['type']['name']);
        $this->assertSame('عدسی نازک', $item->configuration['lens']['material']['name']);
        $this->assertSame(['پوشش ضدانعکاس'], array_column($item->configuration['lens']['coatings'], 'name'));
        $this->assertSame(1_750_000, $item->unit_price);
        $this->assertSame(1_750_000, $item->configuration['pricing']['line_total']);
    }

    public function test_the_admin_order_pages_show_the_stored_configuration(): void
    {
        $this->configureToReview();
        $this->post(route('configurator.add', $this->frame));

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());

        $admin = User::factory()->role(UserRole::SuperAdmin)->create();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('عدسی تک‌بین')
            ->assertSee('پوشش ضدانعکاس');

        $this->actingAs($admin)
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('عدسی تک‌بین')
            ->assertSee('فریم + عدسی طبی');
    }

    public function test_checkout_recomputes_lens_prices_instead_of_trusting_the_cart(): void
    {
        $this->configureToReview();
        $this->post(route('configurator.add', $this->frame));

        $this->singleVision->update(['price' => 900_000]);

        ['order' => $order] = app(CheckoutService::class)->place($this->payload());

        $this->assertSame(2_200_000, $order->items->first()->unit_price);
        $this->assertSame(2_200_000, $order->subtotal);
    }

    public function test_a_configured_line_can_be_reopened_and_reconfigured(): void
    {
        $this->actingAs(User::factory()->create());

        $this->configureToReview();
        $this->post(route('configurator.add', $this->frame));

        $cart = app(CartService::class);
        $item = $cart->items()->first();

        $this->get(route('configurator.edit', [$this->frame, $item]))
            ->assertRedirect(route('configurator.lens', $this->frame));

        // Reopen, switch to the blue-light lens without a prescription.
        $this->post(route('configurator.lens.store', $this->frame), [
            'lens_type_id' => $this->blueLight->id,
        ])->assertRedirect(route('configurator.options', $this->frame));

        $this->post(route('configurator.options.store', $this->frame), [
            'lens_material_id' => $this->standardMaterial->id,
            'coating_ids' => [$this->uvFilter->id],
        ])->assertRedirect(route('configurator.prescription', $this->frame));

        $this->post(route('configurator.prescription.store', $this->frame), [])
            ->assertRedirect(route('configurator.review', $this->frame));

        $this->post(route('configurator.add', $this->frame))
            ->assertRedirect(route('cart.index'));

        $item->refresh();

        $this->assertSame(1, CartItem::query()->count());
        $this->assertSame($this->blueLight->id, $item->lens_type_id);
        $this->assertNull($item->prescription_data);
        // 1,000,000 frame + 650,000 blue light + 80,000 UV400
        $this->assertSame(1_730_000, $item->unit_price);
    }

    /* ------------------------------------------------------------
       Validation
       ------------------------------------------------------------ */

    public function test_a_prescription_lens_rejects_missing_diopter_values(): void
    {
        $this->startDraft();
        $this->chooseSingleVision();

        $this->post(route('configurator.prescription.store', $this->frame), [
            'with_prescription' => 1,
        ])->assertSessionHasErrors(['od_sph', 'os_sph', 'pd']);
    }

    public function test_progressive_lenses_require_an_addition_value(): void
    {
        $this->startDraft();

        $this->post(route('configurator.lens.store', $this->frame), [
            'lens_type_id' => $this->progressive->id,
        ]);

        $this->post(route('configurator.options.store', $this->frame), [
            'lens_material_id' => $this->standardMaterial->id,
        ]);

        $this->post(route('configurator.prescription.store', $this->frame), [
            'with_prescription' => 1,
            'od_sph' => '-2.00',
            'os_sph' => '-2.00',
            'pd' => '63',
        ])->assertSessionHasErrors(['addition']);
    }

    public function test_an_axis_is_required_when_cylinder_is_given(): void
    {
        $this->startDraft();
        $this->chooseSingleVision();

        $this->post(route('configurator.prescription.store', $this->frame), [
            'with_prescription' => 1,
            'od_sph' => '-1.00',
            'od_cyl' => '-0.75',
            'os_sph' => '-1.00',
            'pd' => '62',
        ])->assertSessionHasErrors(['od_axis']);
    }

    public function test_lens_prices_must_come_from_the_active_catalogue(): void
    {
        $this->startDraft();

        $disabled = $this->lensOption(LensOptionCategory::Type, 'disabled-type', 'عدسی غیرفعال', 100_000, [
            'requires_prescription' => true,
            'is_active' => false,
        ]);

        $this->post(route('configurator.lens.store', $this->frame), [
            'lens_type_id' => $disabled->id,
        ])->assertSessionHasErrors(['lens_type_id']);
    }

    public function test_the_wizard_requires_a_frame_selection_first(): void
    {
        $this->get(route('configurator.lens', $this->frame))
            ->assertRedirect(route('product.show', $this->frame));
    }

    /* ------------------------------------------------------------
       Helpers
       ------------------------------------------------------------ */

    /** Run the wizard up to the review step with a single-vision prescription. */
    private function configureToReview(): void
    {
        $this->startDraft();
        $this->chooseSingleVision();

        $this->post(route('configurator.options.store', $this->frame), [
            'lens_material_id' => $this->thinMaterial->id,
            'coating_ids' => [$this->antiReflective->id],
        ])->assertRedirect(route('configurator.prescription', $this->frame));

        $this->post(route('configurator.prescription.store', $this->frame), [
            'with_prescription' => 1,
            'od_sph' => '-1.25',
            'od_cyl' => '-0.50',
            'od_axis' => '90',
            'os_sph' => '-1.75',
            'pd' => '63',
        ])->assertRedirect(route('configurator.review', $this->frame));
    }

    private function startDraft(): void
    {
        $this->post(route('configurator.start', $this->frame), ['quantity' => 1])
            ->assertRedirect(route('configurator.lens', $this->frame));
    }

    private function chooseSingleVision(): void
    {
        $this->post(route('configurator.lens.store', $this->frame), [
            'lens_type_id' => $this->singleVision->id,
        ])->assertRedirect(route('configurator.options', $this->frame));
    }

    /** @return array<string, string> */
    private function payload(): array
    {
        return [
            'email' => 'buyer@example.com',
            'phone' => '09121234567',
            'first_name' => 'خریدار',
            'last_name' => 'تست',
            'province' => 'سمنان',
            'city' => 'شاهرود',
            'postal_code' => '3610000000',
            'address' => 'خیابان نمونه، پلاک ۱',
            'shipping_method' => 'post',
        ];
    }

    /** @param  array<string, mixed>  $overrides */
    private function lensOption(
        LensOptionCategory $category,
        string $slug,
        string $name,
        int $price,
        array $overrides = [],
    ): LensOption {
        return LensOption::create(array_merge([
            'category' => $category,
            'slug' => $slug,
            'name' => $name,
            'description' => 'توضیح '.$name,
            'price' => $price,
            'requires_prescription' => false,
            'requires_add' => false,
            'is_active' => true,
            'position' => 1,
        ], $overrides));
    }
}
