<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->role(UserRole::SuperAdmin)->create();
        $this->category = Category::factory()->create();
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'عینک طبی جدید',
            'sku' => 'AK-TEST-001',
            'category_id' => $this->category->id,
            'price' => 1_500_000,
            'gender' => Gender::Unisex->value,
            'stock' => 12,
            'low_stock_threshold' => 3,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_an_admin_can_create_a_product(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload())
            ->assertRedirect();

        $product = Product::where('sku', 'AK-TEST-001')->first();

        $this->assertNotNull($product);
        $this->assertSame('عینک طبی جدید', $product->name);
        $this->assertNotNull($product->slug, 'A slug must be generated.');
        $this->assertTrue($product->is_active);
        $this->assertNotNull($product->published_at);
    }

    public function test_a_missing_name_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['name' => '']))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_a_duplicate_sku_is_rejected(): void
    {
        Product::factory()->create(['sku' => 'AK-DUP-1', 'category_id' => $this->category->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['sku' => 'AK-DUP-1']))
            ->assertSessionHasErrors('sku');
    }

    public function test_a_negative_price_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['price' => -1]))
            ->assertSessionHasErrors('price');
    }

    public function test_a_compare_at_price_below_the_price_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload([
                'compare_at_price' => 1_000_000,
            ]))
            ->assertSessionHasErrors('compare_at_price');
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload(['category_id' => 9999]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_an_uploaded_image_is_stored(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload([
                'images' => [UploadedFile::fake()->image('frame.jpg', 800, 600)],
            ]))
            ->assertRedirect();

        $product = Product::where('sku', 'AK-TEST-001')->first();

        $this->assertSame(1, $product->images()->count());

        $path = $product->images()->first()->path;
        Storage::disk('public')->assertExists($path);
    }

    public function test_a_stored_image_is_served_when_the_storage_link_is_missing(): void
    {
        // Storage::fake means public/storage does not exist, which is exactly
        // the state of a local install where `storage:link` was never run.
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload([
                'images' => [UploadedFile::fake()->image('frame.jpg', 400, 300)],
            ]))
            ->assertRedirect();

        $image = Product::where('sku', 'AK-TEST-001')->first()->images()->first();

        $this->assertStringContainsString('/media/products/', $image->url());

        $this->actingAs($this->admin)
            ->get($image->url())
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
    }

    public function test_an_image_that_is_gone_from_the_disk_falls_back_to_the_placeholder(): void
    {
        $image = new ProductImage(['path' => 'products/vanished.jpg']);

        $this->assertStringContainsString('placeholder-product.svg', $image->url());
    }

    public function test_the_media_route_never_serves_paths_outside_the_products_folder(): void
    {
        $this->actingAs($this->admin)
            ->get('/media/products/..%2Fsecret.txt')
            ->assertNotFound();
    }

    public function test_a_non_image_upload_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload([
                'images' => [UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_an_oversized_upload_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->payload([
                'images' => [UploadedFile::fake()->image('huge.jpg')->size(9000)],
            ]))
            ->assertSessionHasErrors('images.0');
    }

    public function test_an_admin_can_update_a_product(): void
    {
        $product = Product::factory()->create([
            'sku' => 'AK-UPD-1',
            'category_id' => $this->category->id,
            'price' => 1_000_000,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.update', $product->id), $this->payload([
                'sku' => 'AK-UPD-1',
                'name' => 'نام ویرایش‌شده',
                'price' => 2_000_000,
            ]))
            ->assertRedirect();

        $product->refresh();

        $this->assertSame('نام ویرایش‌شده', $product->name);
        $this->assertSame(2_000_000, (int) $product->price);
    }

    public function test_updating_keeps_the_existing_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'AK-KEEP-1', 'category_id' => $this->category->id]);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.update', $product->id), $this->payload(['sku' => 'AK-KEEP-1']))
            ->assertSessionHasNoErrors();
    }

    public function test_a_product_can_be_toggled_inactive(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'is_active' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.toggle', $product->id))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_a_product_can_be_duplicated(): void
    {
        $product = Product::factory()->create([
            'sku' => 'AK-DUPL-1',
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.duplicate', $product->id))
            ->assertRedirect();

        $this->assertSame(2, Product::query()->count());
        $this->assertSame(2, Product::query()->distinct()->count('sku'), 'The copy needs its own SKU.');

        $copy = Product::where('name', $product->name.' (کپی)')->first();
        $this->assertNotNull($copy);
        $this->assertFalse($copy->is_active, 'A copy starts unpublished.');
        $this->assertNotSame($product->slug, $copy->slug);
    }

    public function test_the_created_product_appears_in_the_admin_list(): void
    {
        Product::factory()->create([
            'name' => 'عینک لیست',
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('عینک لیست');
    }

    public function test_a_product_can_be_searched_by_name_in_the_admin_list(): void
    {
        Product::factory()->create(['name' => 'عینک آفتابی ویژه', 'category_id' => $this->category->id]);
        Product::factory()->create(['name' => 'عینک طبی دیگر', 'category_id' => $this->category->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['q' => 'آفتابی']))
            ->assertOk()
            ->assertSee('عینک آفتابی ویژه')
            ->assertDontSee('عینک طبی دیگر');
    }

    public function test_a_customer_cannot_reach_the_admin_product_actions(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $this->actingAs($customer)
            ->post(route('admin.products.store'), $this->payload())
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.products.update', $product->id), $this->payload())
            ->assertForbidden();
    }
}
