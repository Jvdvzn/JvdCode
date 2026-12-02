<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\SeoEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_cannot_reach_the_article_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.articles.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.articles.create'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.articles.store'), ['title' => 'x'])->assertForbidden();
    }

    public function test_a_content_editor_can_create_an_article(): void
    {
        $editor = User::factory()->role(UserRole::ContentEditor)->create();
        $category = ArticleCategory::factory()->create();

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload($category, [
            'title' => 'راهنمای لنز طبی',
            'seo_title' => 'راهنمای انتخاب لنز طبی | مجله',
        ]));

        $article = Article::query()->firstOrFail();

        $response->assertRedirect(route('admin.articles.edit', $article));

        $this->assertSame('راهنمای لنز طبی', $article->title);
        $this->assertSame(Article::STATUS_PUBLISHED, $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertSame($editor->id, $article->user_id);
        $this->assertNotEmpty($article->slug);

        $this->assertCount(2, $article->tags);

        $this->assertDatabaseHas('seo_entries', [
            'key' => 'blog.article:'.$article->id,
            'title' => 'راهنمای انتخاب لنز طبی | مجله',
        ]);
    }

    public function test_a_product_manager_cannot_create_articles(): void
    {
        $this->actingAs(User::factory()->role(UserRole::ProductManager)->create())
            ->get(route('admin.articles.create'))
            ->assertForbidden();
    }

    public function test_a_scheduled_article_requires_a_publication_date(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post(route('admin.articles.store'), $this->payload(ArticleCategory::factory()->create(), [
                'status' => Article::STATUS_SCHEDULED,
                'published_at' => '',
            ]))
            ->assertSessionHasErrors('published_at');
    }

    public function test_a_duplicate_slug_is_rejected(): void
    {
        $existing = Article::factory()->create(['slug' => 'duplicate-slug']);
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)
            ->post(route('admin.articles.store'), $this->payload(ArticleCategory::factory()->create(), [
                'slug' => $existing->slug,
            ]))
            ->assertSessionHasErrors('slug');
    }

    public function test_article_body_is_sanitised_on_save(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->payload(
            ArticleCategory::factory()->create(),
            ['body' => '<p>متن</p><script>alert(1)</script><a href="javascript:alert(1)">بد</a>'],
        ));

        $article = Article::query()->firstOrFail();

        $this->assertStringNotContainsString('<script', $article->body);
        $this->assertStringNotContainsString('javascript:', $article->body);
        $this->assertStringContainsString('متن', $article->body);
    }

    public function test_an_administrator_can_publish_and_unpublish(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->draft()->create();

        $this->actingAs($admin)->post(route('admin.articles.toggle', $article))->assertRedirect();

        $article->refresh();
        $this->assertSame(Article::STATUS_PUBLISHED, $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertTrue($article->isPublished());

        $this->actingAs($admin)->post(route('admin.articles.toggle', $article))->assertRedirect();

        $this->assertSame(Article::STATUS_DRAFT, $article->refresh()->status);
    }

    public function test_a_draft_can_be_previewed_but_is_not_public(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->draft()->create(['title' => 'پیش‌نویس ویژه']);

        $this->get(route('blog.show', $article))->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.articles.preview', $article))
            ->assertOk()
            ->assertSee('پیش‌نویس ویژه')
            ->assertSee('noindex,nofollow', false);
    }

    public function test_deleting_an_article_removes_its_seo_override(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create();

        SeoEntry::create([
            'key' => 'blog.article:'.$article->id,
            'title' => 'عنوان سفارشی',
            'description' => 'توضیح',
        ]);

        $this->actingAs($admin)->delete(route('admin.articles.destroy', $article))->assertRedirect();

        $this->assertSoftDeleted($article);
        $this->assertDatabaseMissing('seo_entries', ['key' => 'blog.article:'.$article->id]);
    }

    public function test_an_image_can_be_uploaded_for_articles(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post(route('admin.media.store'), [
                'file' => UploadedFile::fake()->image('frame.jpg', 800, 600),
            ])
            ->assertOk()
            ->assertJsonStructure(['url', 'path']);

        $this->assertNotEmpty(Storage::disk('public')->allFiles('articles'));
    }

    public function test_a_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post(route('admin.media.store'), [
                'file' => UploadedFile::fake()->create('invoice.pdf', 40, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_blog_categories_can_be_managed(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)
            ->post(route('admin.article-categories.store'), [
                'name' => 'دسته تازه',
                'position' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $category = ArticleCategory::query()->where('name', 'دسته تازه')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.article-categories.update', $category), [
                'name' => 'دسته ویرایش‌شده',
                'position' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('دسته ویرایش‌شده', $category->refresh()->name);

        $this->actingAs($admin)
            ->delete(route('admin.article-categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('article_categories', ['id' => $category->id]);
    }

    public function test_the_editor_screens_render_for_staff(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create(['title' => 'نوشته قابل ویرایش', 'user_id' => $admin->id]);

        $this->actingAs($admin)->get(route('admin.articles.create'))->assertOk()->assertSee('بخش‌های دلخواه');
        $this->actingAs($admin)->get(route('admin.articles.edit', $article))->assertOk()->assertSee('نوشته قابل ویرایش');
        $this->actingAs($admin)->get(route('admin.article-categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.seo.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.messages.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.assistant.index'))->assertOk();
    }

    public function test_article_social_and_focus_keyword_settings_are_saved(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->payload(
            ArticleCategory::factory()->create(),
            [
                'seo_focus_keyword' => 'فریم طبی',
                'seo_og_title' => 'عنوان اشتراک‌گذاری',
                'seo_og_description' => 'توضیح اشتراک‌گذاری',
                'seo_twitter_card' => 'summary',
            ],
        ));

        $article = Article::query()->firstOrFail();

        $this->assertDatabaseHas('seo_entries', [
            'key' => 'blog.article:'.$article->id,
            'focus_keyword' => 'فریم طبی',
            'og_title' => 'عنوان اشتراک‌گذاری',
            'twitter_card' => 'summary',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(ArticleCategory $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'مقاله آزمایشی',
            'slug' => '',
            'article_category_id' => $category->id,
            'excerpt' => 'خلاصه مقاله',
            'body' => '<p>متن کامل مقاله</p><h2>بخش دوم</h2>',
            'sections' => json_encode([
                ['type' => 'callout', 'title' => 'نکته', 'text' => 'متن نکته'],
                ['type' => 'image', 'url' => 'javascript:alert(1)', 'alt' => 'بد'],
            ], JSON_UNESCAPED_UNICODE),
            'template' => 'standard',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => '',
            'is_featured' => '1',
            'tags' => 'عینک طبی, راهنما',
            'seo_title' => '',
            'seo_description' => '',
            'seo_canonical' => '',
            'seo_og_image' => '',
            'seo_schema_type' => '',
            'seo_robots_index' => '1',
            'seo_robots_follow' => '1',
        ], $overrides);
    }
}
