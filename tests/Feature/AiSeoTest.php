<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\AssistantSetting;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Seo\LinkReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AiSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_explicitly_allows_search_and_answer_crawlers_and_keeps_private_paths_closed(): void
    {
        $response = $this->get(route('robots'))->assertOk();

        $robots = $response->getContent();

        foreach (['Googlebot', 'Bingbot', 'OAI-SearchBot', 'PerplexityBot', 'ChatGPT-User'] as $bot) {
            $this->assertStringContainsString('User-agent: '.$bot, $robots);
        }

        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /checkout', $robots);
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $robots);
        $this->assertStringNotContainsString('Disallow: /build', $robots);
        $this->assertStringNotContainsString('Disallow: /images', $robots);
        $this->assertStringNotContainsString('Disallow: /catalog', $robots);
    }

    public function test_the_crawler_policy_controls_training_and_ai_answer_bots(): void
    {
        StoreSetting::set('ai_crawler_policy', 'search_only');
        $searchOnly = $this->get(route('robots'))->getContent();

        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /", $searchOnly);
        $this->assertStringContainsString("User-agent: Google-Extended\nDisallow: /", $searchOnly);
        $this->assertStringContainsString('User-agent: OAI-SearchBot', $searchOnly);
        $this->assertStringNotContainsString("User-agent: OAI-SearchBot\nDisallow: /", $searchOnly);

        StoreSetting::set('ai_crawler_policy', 'block_ai');
        $blocked = $this->get(route('robots'))->getContent();

        $this->assertStringContainsString("User-agent: OAI-SearchBot\nDisallow: /", $blocked);
        $this->assertStringContainsString("User-agent: PerplexityBot\nDisallow: /", $blocked);
        $this->assertStringContainsString("User-agent: Googlebot\nDisallow: /admin", $blocked);
    }

    public function test_llms_txt_and_llms_full_txt_are_generated_from_public_data(): void
    {
        $category = Category::factory()->create(['name' => 'عینک آفتابی تست']);
        $product = Product::factory()->simple()->create([
            'name' => 'محصول تست LLMS',
            'category_id' => $category->id,
            'price' => 1234000,
            'frame_color' => 'مشکی',
        ]);
        $article = Article::factory()->create(['title' => 'راهنمای تست']);

        $concise = $this->get(route('llms.index'))->assertOk();
        $concise->assertHeader('content-type', 'text/plain; charset=UTF-8');
        $this->assertStringContainsString('# AK_optic', $concise->getContent());
        $this->assertStringContainsString('عینک آفتابی تست', $concise->getContent());
        $this->assertStringNotContainsString('/admin', $concise->getContent());
        $this->assertStringContainsString(route('sitemap'), $concise->getContent());

        $full = $this->get(route('llms.full'))->assertOk();
        $this->assertStringContainsString($product->name, $full->getContent());
        $this->assertStringContainsString('1,234,000', $full->getContent());
        $this->assertStringContainsString($article->title, $full->getContent());
    }

    public function test_llms_files_can_be_disabled(): void
    {
        StoreSetting::set('llms_enabled', false);

        $this->get(route('llms.index'))->assertNotFound();
        $this->get(route('llms.full'))->assertNotFound();
    }

    public function test_a_product_page_publishes_extended_product_data_and_faq_schema(): void
    {
        $product = Product::factory()->simple()->create([
            'name' => 'عینک تست ساختار',
            'sku' => 'AK-AI-1',
            'price' => 2500000,
            'frame_color' => 'قهوه‌ای',
            'frame_material' => 'استات',
            'frame_size' => '52-18-145',
        ]);

        Faq::create([
            'faqable_type' => $product->getMorphClass(),
            'faqable_id' => $product->id,
            'question' => 'این عینک برای صورت گرد مناسب است؟',
            'answer' => 'بله، فرم گرد و اندازه متوسط آن برای صورت گرد مناسب است.',
            'is_active' => true,
        ]);

        $response = $this->get(route('product.show', $product))->assertOk();
        $graph = $this->graph($response);

        $node = collect($graph)->firstWhere('@type', 'Product');

        $this->assertSame('AK-AI-1', $node['mpn']);
        $this->assertSame('قهوه‌ای', $node['color']);
        $this->assertSame('52-18-145', $node['size']);
        $this->assertNotEmpty($node['additionalProperty']);
        $this->assertContains('FAQPage', $this->types($graph));
        $response->assertSee('این عینک برای صورت گرد مناسب است؟');
    }

    public function test_an_article_publishes_keywords_word_count_references_and_faq(): void
    {
        $article = Article::factory()->create([
            'title' => 'مقاله ساختاریافته',
            'references' => [['title' => 'منبع معتبر', 'url' => 'https://example.test/reference']],
        ]);

        $article->tags()->create(['name' => 'راهنمای عینک', 'slug' => 'guide-test']);

        Faq::create([
            'faqable_type' => $article->getMorphClass(),
            'faqable_id' => $article->id,
            'question' => 'آیا این مقاله برای خرید کافی است؟',
            'answer' => 'بله، نکات اصلی انتخاب فریم را پوشش می‌دهد.',
            'is_active' => true,
        ]);

        $response = $this->get(route('blog.show', $article))->assertOk();
        $node = collect($this->graph($response))->firstWhere('@type', 'BlogPosting');

        $this->assertNotNull($node);
        $this->assertArrayHasKey('wordCount', $node);
        $this->assertStringContainsString('راهنمای عینک', (string) $node['keywords']);
        $this->assertContains('https://example.test/reference', $node['citation']);
        $response->assertSee('منبع معتبر');
        $response->assertSee('آیا این مقاله برای خرید کافی است؟');
    }

    public function test_a_category_page_shows_the_buying_guide_characteristics_faq_and_related_articles(): void
    {
        $category = Category::factory()->create([
            'name' => 'عینک آفتابی راهنما',
            'slug' => 'guide-sunglasses',
            'buying_guide' => 'برای انتخاب عینک آفتابی به UV400 و اندازه فریم توجه کنید.',
            'characteristics' => ['محافظت UV400', 'فریم سبک'],
        ]);

        Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);

        Article::factory()->create(['title' => 'راهنمای عینک آفتابی راهنما']);

        Faq::create([
            'faqable_type' => $category->getMorphClass(),
            'faqable_id' => $category->id,
            'question' => 'عینک آفتابی چه ویژگی‌ای باید داشته باشد؟',
            'answer' => 'حداقل محافظت UV400 داشته باشد.',
            'is_active' => true,
        ]);

        $response = $this->get(route('catalog.index', ['category' => $category->slug]))->assertOk();

        $response->assertSee('راهنمای خرید عینک آفتابی راهنما');
        $response->assertSee('برای انتخاب عینک آفتابی به UV400');
        $response->assertSee('محافظت UV400');
        $response->assertSee('عینک آفتابی چه ویژگی‌ای باید داشته باشد؟');
        $response->assertSee('راهنمای عینک آفتابی راهنما');
        $this->assertContains('FAQPage', $this->types($this->graph($response)));
    }

    public function test_an_administrator_can_manage_faqs_for_products(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.faqs.store'), [
                'target' => 'product:'.$product->id,
                'question' => 'آیا این فریم گارانتی دارد؟',
                'answer' => 'بله، شرایط گارانتی در صفحه بازگشت توضیح داده شده است.',
                'position' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $faq = Faq::query()->firstOrFail();

        $this->assertSame($product->getMorphClass(), $faq->faqable_type);
        $this->assertSame($product->id, $faq->faqable_id);

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('آیا این فریم گارانتی دارد؟');
    }

    public function test_a_customer_cannot_manage_faqs(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.faqs.index'))
            ->assertForbidden();
    }

    public function test_the_ai_readiness_dashboard_and_export_are_available_to_staff_only(): void
    {
        Product::factory()->create();
        Article::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.seo.readiness'))
            ->assertForbidden();

        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)
            ->get(route('admin.seo.readiness'))
            ->assertOk()
            ->assertSee('امتیاز آمادگی')
            ->assertSee('GEO/AEO');

        $export = $this->actingAs($admin)->get(route('admin.seo.readiness.export'))->assertOk();

        $export->assertHeader('content-type', 'application/json');
        $this->assertIsInt(json_decode($export->getContent(), true)['score']);
    }

    public function test_the_link_check_command_records_broken_and_orphan_pages(): void
    {
        Storage::fake('local');

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .'<url><loc>'.url('/').'</loc></url>'
            .'<url><loc>'.url('/product/a').'</loc></url>'
            .'<url><loc>'.url('/product/b').'</loc></url>'
            .'<url><loc>'.url('/blog/orphan').'</loc></url>'
            .'</urlset>';

        Http::fake([
            route('sitemap') => Http::response($xml, 200, ['Content-Type' => 'application/xml']),
            url('/') => Http::response('<a href="/product/a">a</a><a href="/product/b">b</a>', 200),
            url('/product/a') => Http::response('<a href="/">home</a><a href="/missing-page">x</a>', 200),
            url('/product/b') => Http::response('', 500),
            url('/blog/orphan') => Http::response('<p>no links here</p>', 200),
        ]);

        $this->artisan('seo:check-links')->assertSuccessful();

        $report = app(LinkReport::class)->get();

        $this->assertNotNull($report);
        $this->assertSame(1, count($report['broken']));
        $this->assertContains('/blog/orphan', $report['orphans']);
        $this->assertContains('/missing-page', $report['unlisted_internal_links']);
    }

    public function test_global_ai_seo_settings_are_saved_and_affect_robots_and_llms(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)
            ->put(route('admin.seo.settings.update'), [
                'brand_description' => 'AK_optic فروشگاه تخصصی عینک در ایران است.',
                'store_logo' => 'https://example.test/logo.png',
                'ai_crawler_policy' => 'search_only',
                'llms_enabled' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('search_only', StoreSetting::get('ai_crawler_policy'));
        $this->assertFalse(StoreSetting::get('llms_enabled'));

        $this->get(route('robots'))->assertSee('User-agent: GPTBot', false);
        $this->get(route('llms.index'))->assertNotFound();
    }

    public function test_the_article_ai_draft_workflow_returns_a_draft_without_saving_or_publishing(): void
    {
        $this->configureAssistant();

        Http::fake([
            'ai.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'راهنمای انتخاب فریم',
                            'excerpt' => 'خلاصه پیشنهادی',
                            'body' => '<p>متن پیشنویس</p><script>alert(1)</script><h2>بخش</h2>',
                            'faqs' => [['question' => 'سوال؟', 'answer' => 'پاسخ.']],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ]),
        ]);

        $admin = User::factory()->role(UserRole::Admin)->create();

        $response = $this->actingAs($admin)
            ->postJson(route('admin.articles.ai-draft'), ['topic' => 'انتخاب فریم', 'focus_keyword' => 'فریم'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $draft = $response->json('draft');

        $this->assertSame('راهنمای انتخاب فریم', $draft['title']);
        $this->assertStringNotContainsString('<script', $draft['body']);
        $this->assertCount(1, $draft['faqs']);
        $this->assertSame(0, Article::query()->count());
    }

    public function test_the_ai_draft_endpoint_is_forbidden_for_customers_and_requires_an_assistant(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('admin.articles.ai-draft'), ['topic' => 'انتخاب فریم'])
            ->assertForbidden();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->postJson(route('admin.articles.ai-draft'), ['topic' => 'انتخاب فریم'])
            ->assertStatus(503);
    }

    public function test_the_product_edit_screen_shows_the_seo_analysis_panel(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('تحلیل سئو و AEO محصول');
    }

    private function configureAssistant(): void
    {
        AssistantSetting::setMany([
            'enabled' => true,
            'base_url' => 'https://ai.test/v1',
            'model' => 'test-model',
            'api_key' => 'test-key',
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function graph(TestResponse $response): array
    {
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);

        $this->assertNotEmpty($matches, 'JSON-LD block missing.');

        $decoded = json_decode(trim($matches[1]), true);

        $this->assertIsArray($decoded, 'Invalid JSON-LD.');

        return $decoded['@graph'] ?? [];
    }

    /** @param  array<int, array<string, mixed>>  $graph
     * @return array<int, string> */
    private function types(array $graph): array
    {
        return array_map(fn (array $node) => (string) ($node['@type'] ?? ''), $graph);
    }
}
