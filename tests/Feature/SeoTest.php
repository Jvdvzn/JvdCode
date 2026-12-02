<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoEntry;
use App\Models\User;
use App\Seo\ArticleSeoAnalyzer;
use App\Seo\SeoAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_publishes_organization_website_and_breadcrumbs(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $graph = $this->graph($response);

        $this->assertContains('WebSite', $this->types($graph));
        $this->assertContains('Organization', $this->types($graph));
        $this->assertContains('BreadcrumbList', $this->types($graph));

        $response->assertSee('<link rel="canonical" href="'.route('home').'">', false);
        $response->assertSee('<meta name="robots" content="index,follow">', false);
    }

    public function test_a_product_publishes_product_and_offer_schema_from_real_data(): void
    {
        $product = Product::factory()->simple()->create([
            'name' => 'عینک آفتابی تست',
            'sku' => 'AK-SEO-1',
            'price' => 2400000,
            'stock' => 4,
        ]);

        $graph = $this->graph($this->get(route('product.show', $product))->assertOk());

        $node = collect($graph)->firstWhere('@type', 'Product');

        $this->assertNotNull($node);
        $this->assertSame('AK-SEO-1', $node['sku']);
        $this->assertSame('2400000', $node['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $node['offers']['availability']);
        $this->assertArrayNotHasKey('aggregateRating', $node);
    }

    public function test_aggregate_rating_is_only_published_when_real_reviews_exist(): void
    {
        $product = Product::factory()->simple()->create([
            'rating_avg' => 4.5,
            'rating_count' => 3,
        ]);

        $graph = $this->graph($this->get(route('product.show', $product))->assertOk());
        $node = collect($graph)->firstWhere('@type', 'Product');

        $this->assertSame('4.5', $node['aggregateRating']['ratingValue']);
        $this->assertSame('3', $node['aggregateRating']['reviewCount']);
    }

    public function test_a_category_page_publishes_an_item_list_and_breadcrumbs(): void
    {
        $category = Category::factory()->create(['slug' => 'schema-category', 'name' => 'دسته تست']);
        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'محصول دسته تست',
            'is_active' => true,
        ]);

        $graph = $this->graph($this->get(route('catalog.index', ['category' => $category->slug]))->assertOk());

        $this->assertContains('CollectionPage', $this->types($graph));

        $collection = collect($graph)->firstWhere('@type', 'CollectionPage');

        $this->assertSame('ItemList', $collection['mainEntity']['@type']);
        $this->assertContains('BreadcrumbList', $this->types($graph));
    }

    public function test_an_article_publishes_blog_posting_with_its_real_author(): void
    {
        $author = User::factory()->create(['name' => 'نویسنده سئو']);
        $article = Article::factory()->create([
            'title' => 'مقاله تست سئو',
            'user_id' => $author->id,
            'published_at' => now()->subDay(),
        ]);

        $graph = $this->graph($this->get(route('blog.show', $article))->assertOk());
        $node = collect($graph)->firstWhere('@type', 'BlogPosting');

        $this->assertNotNull($node);
        $this->assertSame('نویسنده سئو', $node['author']['name']);
        $this->assertContains('BreadcrumbList', $this->types($graph));
    }

    public function test_a_page_with_visible_faqs_publishes_faq_schema(): void
    {
        $page = Page::create([
            'title' => 'سوالات متداول',
            'slug' => 'faq-page',
            'body' => 'پاسخ‌های پرتکرار',
            'is_published' => true,
        ]);

        Faq::create([
            'page_id' => $page->id,
            'question' => 'ارسال چقدر طول می‌کشد؟',
            'answer' => 'دو تا چهار روز کاری.',
            'is_active' => true,
        ]);

        $graph = $this->graph($this->get(route('page.show', $page))->assertOk());

        $this->assertContains('FAQPage', $this->types($graph));
    }

    public function test_an_administrator_override_replaces_the_computed_metadata(): void
    {
        SeoEntry::create([
            'key' => 'home',
            'title' => 'عنوان سفارشی صفحه اصلی',
            'description' => 'توضیح سفارشی صفحه اصلی',
            'canonical' => 'https://example.test/canonical-home',
            'robots_index' => false,
            'robots_follow' => false,
        ]);

        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('<title>عنوان سفارشی صفحه اصلی</title>', false);
        $response->assertSee('<meta name="description" content="توضیح سفارشی صفحه اصلی">', false);
        $response->assertSee('<link rel="canonical" href="https://example.test/canonical-home">', false);
        $response->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    public function test_the_seo_dashboard_is_limited_to_staff(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.seo.index'))
            ->assertForbidden();
    }

    public function test_an_administrator_can_manage_page_metadata_from_the_dashboard(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        Product::factory()->create(['name' => 'محصول فهرست سئو']);

        $this->actingAs($admin)
            ->get(route('admin.seo.index'))
            ->assertOk()
            ->assertSee('محصول فهرست سئو');

        $this->actingAs($admin)->get(route('admin.seo.edit', 'home'))->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.seo.update', 'home'), [
                'title' => 'خانه از پنل سئو',
                'description' => 'توضیح خانه از پنل سئو',
                'robots_index' => '1',
                'robots_follow' => '1',
                'twitter_card' => 'summary_large_image',
            ])
            ->assertRedirect(route('admin.seo.edit', 'home'));

        $this->assertDatabaseHas('seo_entries', ['key' => 'home', 'title' => 'خانه از پنل سئو']);

        $this->get(route('home'))->assertSee('<title>خانه از پنل سئو</title>', false);

        $this->actingAs($admin)->delete(route('admin.seo.destroy', 'home'))->assertRedirect(route('admin.seo.index'));

        $this->assertDatabaseMissing('seo_entries', ['key' => 'home']);
    }

    public function test_the_audit_flags_duplicate_titles(): void
    {
        Product::factory()->create(['meta_title' => 'عنوان تکراری محصول']);
        Product::factory()->create(['meta_title' => 'عنوان تکراری محصول']);

        $rows = app(SeoAudit::class)->rows();

        $duplicates = $rows->filter(fn (array $row) => collect($row['issues'])
            ->contains(fn (array $issue) => str_contains($issue['message'], 'یکسان است')));

        $this->assertGreaterThanOrEqual(2, $duplicates->count());
    }

    public function test_robots_and_sitemap_expose_the_new_public_pages(): void
    {
        $article = Article::factory()->create(['published_at' => now()->subDay()]);
        $draft = Article::factory()->draft()->create();

        $robots = $this->get(route('robots'))->assertOk();
        $robots->assertSee('Sitemap: '.route('sitemap'), false);
        $robots->assertSee('Disallow: /admin', false);
        $robots->assertDontSee('Disallow: /blog', false);
        $robots->assertDontSee('Disallow: /contact', false);

        $xml = $this->get(route('sitemap'))->assertOk()->getContent();

        $this->assertStringContainsString(route('contact'), $xml);
        $this->assertStringContainsString(route('blog.index'), $xml);
        $this->assertStringContainsString(route('blog.show', $article), $xml);
        $this->assertStringNotContainsString(route('blog.show', $draft), $xml);
    }

    public function test_the_article_analyzer_checks_the_focus_keyword_usage(): void
    {
        $article = Article::factory()->create([
            'title' => 'انتخاب فریم طبی',
            'excerpt' => 'انتخاب فریم طبی برای صورت گرد.',
            'body' => '<p>انتخاب فریم طبی به فرم صورت بستگی دارد.</p>',
            'featured_image' => 'articles/frame.jpg',
            'slug' => 'frame-guide',
        ]);

        $entry = new SeoEntry([
            'title' => 'انتخاب فریم طبی | راهنمای کامل',
            'description' => str_repeat('انتخاب فریم طبی مناسب صورت شما. ', 5),
            'focus_keyword' => 'انتخاب فریم طبی',
        ]);

        $report = app(ArticleSeoAnalyzer::class)->analyze($article, $entry);

        $keyword = collect($report['checks'])->firstWhere('key', 'keyword');

        $this->assertSame('ok', $keyword['status']);
        $this->assertGreaterThan(0, $report['score']);
        $this->assertNotEmpty($report['label']);
    }

    /** @return array<int, array<string, mixed>> */
    private function graph(TestResponse $response): array
    {
        $html = $response->getContent();

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);

        $this->assertNotEmpty($matches, 'The page has no JSON-LD block.');

        $decoded = json_decode(trim($matches[1]), true);

        $this->assertIsArray($decoded, 'The JSON-LD block is not valid JSON.');

        return $decoded['@graph'] ?? [];
    }

    /** @param  array<int, array<string, mixed>>  $graph
     * @return array<int, string> */
    private function types(array $graph): array
    {
        return array_map(fn (array $node) => (string) ($node['@type'] ?? ''), $graph);
    }
}
