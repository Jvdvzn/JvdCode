<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private Category $sunglasses;

    private Category $aviator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunglasses = Category::factory()->create(['name' => 'عینک آفتابی', 'slug' => 'sunglasses']);
        $this->aviator = Category::factory()->create([
            'name' => 'خلبانی',
            'slug' => 'aviator',
            'parent_id' => $this->sunglasses->id,
        ]);
    }

    public function test_the_catalogue_lists_active_products_only(): void
    {
        $visible = Product::factory()->create([
            'name' => 'عینک دیده‌شدنی',
            'category_id' => $this->aviator->id,
            'is_active' => true,
            'published_at' => now()->subDay(),
        ]);

        $hidden = Product::factory()->create([
            'name' => 'عینک پنهان',
            'category_id' => $this->aviator->id,
            'is_active' => false,
            'published_at' => null,
        ]);

        $response = $this->get(route('catalog.index'));

        $response->assertOk()
            ->assertSee($visible->name)
            ->assertDontSee($hidden->name);
    }

    public function test_a_parent_category_listing_includes_its_subcategories(): void
    {
        $child = Product::factory()->create([
            'name' => 'محصول زیردسته',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['category' => 'sunglasses']))
            ->assertOk()
            ->assertSee($child->name);
    }

    public function test_search_matches_arabic_spelling_variants_of_the_same_word(): void
    {
        Product::factory()->create([
            'name' => 'عینک طبی کلاسیک',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        // "عليك" uses Arabic yeh and kaf; the indexed text uses Persian letters.
        $response = $this->get(route('search', ['q' => 'عینك']));

        $response->assertOk()->assertSee('عینک طبی کلاسیک');
    }

    public function test_search_matches_the_sku(): void
    {
        $product = Product::factory()->create([
            'name' => 'فریم آزمایشی',
            'sku' => 'AK-TEST-4242',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['q' => 'AK-TEST-4242']))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_brand_filter_restricts_results(): void
    {
        $rayBan = Brand::factory()->create(['name' => 'برند الف', 'slug' => 'brand-a']);
        $other = Brand::factory()->create(['name' => 'برند ب', 'slug' => 'brand-b']);

        Product::factory()->create([
            'name' => 'محصول برند الف',
            'category_id' => $this->aviator->id,
            'brand_id' => $rayBan->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'محصول برند ب',
            'category_id' => $this->aviator->id,
            'brand_id' => $other->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['brand' => ['brand-a']]))
            ->assertOk()
            ->assertSee('محصول برند الف')
            ->assertDontSee('محصول برند ب');
    }

    public function test_price_range_filter_is_applied(): void
    {
        Product::factory()->create([
            'name' => 'فریم اقتصادی نمونه',
            'price' => 500_000,
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'فریم لوکس نمونه',
            'price' => 9_000_000,
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['min_price' => 1_000_000, 'max_price' => 10_000_000]))
            ->assertOk()
            ->assertSee('فریم لوکس نمونه')
            ->assertDontSee('فریم اقتصادی نمونه');
    }

    public function test_sorting_by_price_ascending_orders_the_results(): void
    {
        Product::factory()->create([
            'name' => 'محصول کم‌قیمت تست',
            'price' => 100_000,
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'محصول پرقیمت تست',
            'price' => 8_000_000,
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $html = $this->get(route('catalog.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->getContent();

        $cheap = strpos($html, 'محصول کم‌قیمت تست');
        $expensive = strpos($html, 'محصول پرقیمت تست');

        $this->assertNotFalse($cheap);
        $this->assertNotFalse($expensive);
        $this->assertLessThan($expensive, $cheap, 'Products must be ordered cheapest first.');
    }

    public function test_the_filter_state_is_preserved_in_pagination_links(): void
    {
        Product::factory()->count(30)->create([
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $response = $this->get(route('catalog.index', ['sort' => 'price_asc', 'gender' => 'men']));

        $response->assertOk();
        $this->assertStringContainsString('sort=price_asc', $response->getContent());
    }

    public function test_an_inactive_product_page_returns_not_found(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->aviator->id,
            'is_active' => false,
        ]);

        $this->get(route('product.show', $product))->assertNotFound();
    }

    public function test_an_active_product_page_renders(): void
    {
        $product = Product::factory()->create([
            'name' => 'عینک نمایشی',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_a_product_scheduled_for_a_future_date_returns_not_found(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->aviator->id,
            'is_active' => true,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('product.show', $product))->assertNotFound();
    }

    public function test_an_unknown_category_slug_returns_no_results_instead_of_everything(): void
    {
        Product::factory()->create([
            'name' => 'محصول موجود',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', ['category' => 'does-not-exist']))
            ->assertOk()
            ->assertDontSee('محصول موجود');
    }

    public function test_the_suggestion_endpoint_returns_json_results(): void
    {
        Product::factory()->create([
            'name' => 'عینک پیشنهادی',
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $response = $this->getJson(route('suggest', ['q' => 'عینک']));

        $response->assertOk()
            ->assertJsonStructure(['results' => [['name', 'url', 'thumb', 'price']]]);
    }

    public function test_the_suggestion_endpoint_ignores_single_character_queries(): void
    {
        $this->getJson(route('suggest', ['q' => 'ع']))
            ->assertOk()
            ->assertExactJson(['results' => []]);
    }

    public function test_a_category_listing_canonicalises_to_itself_and_stays_indexable(): void
    {
        Product::factory()->create([
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $response = $this->get(route('catalog.index', ['category' => 'aviator']));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('catalog.index', ['category' => 'aviator']).'">', false)
            ->assertSee('<meta name="robots" content="index,follow">', false);
    }

    public function test_a_filtered_listing_is_not_indexable_and_points_at_the_clean_category(): void
    {
        Product::factory()->create([
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $response = $this->get(route('catalog.index', ['category' => 'aviator', 'gender' => 'men']));

        $response->assertOk()
            ->assertSee('noindex,follow', false)
            ->assertSee('<link rel="canonical" href="'.route('catalog.index', ['category' => 'aviator']).'">', false);
    }

    public function test_search_results_are_not_indexable(): void
    {
        $this->get(route('search', ['q' => 'عینک']))
            ->assertOk()
            ->assertSee('noindex,follow', false);
    }

    public function test_a_category_without_products_is_not_indexable(): void
    {
        $empty = Category::factory()->create(['slug' => 'empty-category']);

        $this->get(route('catalog.index', ['category' => $empty->slug]))
            ->assertOk()
            ->assertSee('noindex,follow', false);
    }

    public function test_a_paginated_category_listing_canonicalises_to_its_own_page(): void
    {
        Product::factory()->count(30)->create([
            'category_id' => $this->aviator->id,
            'is_active' => true,
        ]);

        $canonical = route('catalog.index', ['category' => 'aviator', 'page' => 2]);

        $this->get($canonical)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e($canonical).'">', false)
            ->assertSee('<meta name="robots" content="index,follow">', false);
    }
}
