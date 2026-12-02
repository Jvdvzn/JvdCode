<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sitemap_is_well_formed_xml_with_unique_absolute_urls(): void
    {
        $category = Category::factory()->create(['slug' => 'sunglasses']);
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));

        $urls = $this->sitemapUrls($response->getContent());

        $this->assertNotEmpty($urls);
        $this->assertSame($urls, array_values(array_unique($urls)), 'The sitemap repeats a URL.');

        foreach ($urls as $url) {
            $this->assertStringStartsWith('http://localhost', $url);
        }
    }

    public function test_the_sitemap_lists_every_public_page_type(): void
    {
        $category = Category::factory()->create(['slug' => 'sunglasses']);
        $brand = Brand::factory()->create(['slug' => 'optica']);
        $collection = Collection::create(['name' => 'تازه‌ها', 'slug' => 'new-arrivals', 'is_active' => true]);
        $page = Page::create([
            'title' => 'درباره ما',
            'slug' => 'about',
            'body' => 'درباره فروشگاه',
            'is_published' => true,
        ]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'collection_id' => $collection->id,
        ]);

        $urls = $this->sitemapUrls($this->get(route('sitemap'))->getContent());

        $this->assertContains(route('home'), $urls);
        $this->assertContains(route('catalog.index'), $urls);
        $this->assertContains(route('catalog.index', ['category' => $category->slug]), $urls);
        $this->assertContains(route('brand.show', $brand), $urls);
        $this->assertContains(route('collection.show', $collection), $urls);
        $this->assertContains(route('product.show', $product), $urls);
        $this->assertContains(route('page.show', $page), $urls);
    }

    public function test_the_sitemap_excludes_private_and_transactional_pages(): void
    {
        $xml = $this->get(route('sitemap'))->getContent();

        $privatePaths = [
            '/admin',
            '/account',
            '/cart',
            '/checkout',
            '/login',
            '/register',
            '/forgot-password',
            '/reset-password',
            '/wishlist',
            '/configure',
            '/payment',
            '/prescriptions',
            '/search',
            '/suggest',
            '/webhooks',
            '/monitoring',
        ];

        foreach ($privatePaths as $path) {
            $this->assertStringNotContainsString($path, $xml);
        }
    }

    public function test_the_sitemap_excludes_inactive_unpublished_and_deleted_content(): void
    {
        $category = Category::factory()->create(['slug' => 'optical']);
        $activeProduct = Product::factory()->create(['category_id' => $category->id]);
        $inactiveProduct = Product::factory()->unpublished()->create(['category_id' => $category->id]);
        $futureProduct = Product::factory()->create([
            'category_id' => $category->id,
            'published_at' => now()->addWeek(),
        ]);
        $deletedProduct = Product::factory()->create(['category_id' => $category->id]);
        $deletedProduct->delete();

        $inactiveBrand = Brand::factory()->create(['slug' => 'retired-brand', 'is_active' => false]);
        $inactiveCollection = Collection::create(['name' => 'بایگانی', 'slug' => 'archived', 'is_active' => false]);
        $unpublishedPage = Page::create([
            'title' => 'پیش‌نویس',
            'slug' => 'draft-page',
            'body' => null,
            'is_published' => false,
        ]);
        $deletedPage = Page::create([
            'title' => 'حذف‌شده',
            'slug' => 'deleted-page',
            'body' => null,
            'is_published' => true,
        ]);
        $deletedPage->delete();

        $xml = $this->get(route('sitemap'))->getContent();

        $this->assertStringContainsString(route('product.show', $activeProduct), $xml);
        $this->assertStringNotContainsString(route('product.show', $inactiveProduct), $xml);
        $this->assertStringNotContainsString(route('product.show', $futureProduct), $xml);
        $this->assertStringNotContainsString(route('product.show', $deletedProduct), $xml);
        $this->assertStringNotContainsString(route('brand.show', $inactiveBrand), $xml);
        $this->assertStringNotContainsString(route('collection.show', $inactiveCollection), $xml);
        $this->assertStringNotContainsString(route('page.show', $unpublishedPage), $xml);
        $this->assertStringNotContainsString(route('page.show', $deletedPage), $xml);
    }

    public function test_the_sitemap_lists_a_parent_category_that_only_has_products_in_a_subcategory(): void
    {
        $parent = Category::factory()->create(['slug' => 'optical']);
        $child = Category::factory()->create(['slug' => 'men', 'parent_id' => $parent->id]);
        $empty = Category::factory()->create(['slug' => 'kids']);
        Product::factory()->create(['category_id' => $child->id]);

        $xml = $this->get(route('sitemap'))->getContent();

        $this->assertStringContainsString(route('catalog.index', ['category' => $parent->slug]), $xml);
        $this->assertStringContainsString(route('catalog.index', ['category' => $child->slug]), $xml);
        $this->assertStringNotContainsString(route('catalog.index', ['category' => $empty->slug]), $xml);
    }

    public function test_the_sitemap_lastmod_matches_the_record_modification_date(): void
    {
        $category = Category::factory()->create(['slug' => 'sunglasses']);
        $product = Product::factory()->create(['category_id' => $category->id]);

        Product::withoutTimestamps(fn () => Product::whereKey($product->id)->update(['updated_at' => '2026-05-01 08:30:00']));

        $xml = $this->get(route('sitemap'))->getContent();

        $this->assertStringContainsString('<lastmod>2026-05-01T08:30:00+00:00</lastmod>', $xml);
    }

    public function test_robots_txt_references_the_sitemap_and_blocks_private_areas(): void
    {
        $response = $this->get(route('robots'));

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));

        $response->assertSee('Sitemap: '.route('sitemap'), false);
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Disallow: /checkout', false);
        $response->assertSee('Disallow: /account', false);

        $response->assertDontSee('Disallow: /catalog', false);
        $response->assertDontSee('Disallow: /product', false);
        $response->assertDontSee('Disallow: /brand', false);
        $response->assertDontSee('Disallow: /build', false);
        $response->assertDontSee('Disallow: /images', false);
    }

    /**
     * @return array<int, string>
     */
    private function sitemapUrls(string $xml): array
    {
        $previousSetting = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml);
        libxml_use_internal_errors($previousSetting);

        $this->assertNotFalse($document, 'The sitemap is not well-formed XML.');
        $this->assertSame('urlset', $document->getName());

        $urls = $document->children('http://www.sitemaps.org/schemas/sitemap/0.9')->url;

        $this->assertNotCount(0, $urls, 'The sitemap has no <url> entries.');

        return array_map(fn ($url) => (string) $url->loc, iterator_to_array($urls, false));
    }
}
