<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_blog_lists_published_articles_only(): void
    {
        $published = Article::factory()->create(['title' => 'مقاله منتشرشده']);
        $draft = Article::factory()->draft()->create(['title' => 'مقاله پیش‌نویس']);
        $scheduled = Article::factory()->scheduled()->create(['title' => 'مقاله آینده']);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title)
            ->assertDontSee($scheduled->title);
    }

    public function test_the_blog_can_be_searched(): void
    {
        Article::factory()->create(['title' => 'راهنمای انتخاب فریم طبی']);
        Article::factory()->create(['title' => 'مراقبت از لنز']);

        $this->get(route('blog.index', ['q' => 'فریم']))
            ->assertOk()
            ->assertSee('راهنمای انتخاب فریم طبی')
            ->assertViewHas('articles', fn ($articles) => $articles->total() === 1);
    }

    public function test_a_category_page_shows_its_own_articles_and_subcategories(): void
    {
        $parent = ArticleCategory::factory()->create(['slug' => 'parent-category']);
        $child = ArticleCategory::factory()->create(['slug' => 'child-category', 'parent_id' => $parent->id]);
        $other = ArticleCategory::factory()->create(['slug' => 'other-category']);

        Article::factory()->create(['title' => 'مقاله زیردسته', 'article_category_id' => $child->id]);
        Article::factory()->create(['title' => 'مقاله دسته دیگر', 'article_category_id' => $other->id]);

        $this->get(route('blog.category', $parent))
            ->assertOk()
            ->assertSee('مقاله زیردسته')
            ->assertViewHas('articles', fn ($articles) => $articles->total() === 1);
    }

    public function test_an_inactive_or_unknown_category_returns_not_found(): void
    {
        $hidden = ArticleCategory::factory()->hidden()->create();

        $this->get(route('blog.category', $hidden))->assertNotFound();
        $this->get('/blog/category/does-not-exist')->assertNotFound();
    }

    public function test_a_tag_page_lists_articles_with_that_tag(): void
    {
        $tag = Tag::factory()->create(['name' => 'راهنما', 'slug' => 'rahsnam']);
        $tagged = Article::factory()->create(['title' => 'مقاله برچسب‌دار']);
        $tagged->tags()->attach($tag);
        Article::factory()->create(['title' => 'مقاله بدون برچسب']);

        $this->get(route('blog.tag', $tag))
            ->assertOk()
            ->assertSee('مقاله برچسب‌دار')
            ->assertViewHas('articles', fn ($articles) => $articles->total() === 1);
    }

    public function test_an_article_page_renders_its_body_and_metadata(): void
    {
        $author = User::factory()->create(['name' => 'نویسنده تست']);
        $article = Article::factory()->create([
            'title' => 'راهنمای کامل فریم',
            'body' => '<p>متن اصلی مقاله</p><h2>بخش دوم</h2>',
            'user_id' => $author->id,
            'excerpt' => 'خلاصه مقاله',
        ]);

        $response = $this->get(route('blog.show', $article));

        $response->assertOk()
            ->assertSee('راهنمای کامل فریم')
            ->assertSee('متن اصلی مقاله')
            ->assertSee('نویسنده تست')
            ->assertSee('<h2>بخش دوم</h2>', false);

        $this->assertStringContainsString('BlogPosting', $response->getContent());
        $this->assertStringContainsString('BreadcrumbList', $response->getContent());
    }

    public function test_a_draft_scheduled_or_deleted_article_is_not_publicly_visible(): void
    {
        $draft = Article::factory()->draft()->create();
        $scheduled = Article::factory()->scheduled()->create();
        $deleted = Article::factory()->create();
        $deleted->delete();

        $this->get(route('blog.show', $draft))->assertNotFound();
        $this->get(route('blog.show', $scheduled))->assertNotFound();
        $this->get(route('blog.show', $deleted))->assertNotFound();
    }

    public function test_a_scheduled_article_becomes_visible_once_its_time_passes(): void
    {
        $article = Article::factory()->create([
            'status' => Article::STATUS_SCHEDULED,
            'published_at' => now()->subMinute(),
        ]);

        $this->get(route('blog.show', $article))->assertOk();
    }

    public function test_reading_an_article_increments_the_view_count_without_touching_updated_at(): void
    {
        $article = Article::factory()->create([
            'view_count' => 5,
            'published_at' => now()->subDay(),
        ]);

        $updatedAt = $article->updated_at->toDateTimeString();

        $this->get(route('blog.show', $article))->assertOk();

        $article->refresh();

        $this->assertSame(6, $article->view_count);
        $this->assertSame($updatedAt, $article->updated_at->toDateTimeString());
    }

    public function test_related_articles_come_from_the_same_category(): void
    {
        $category = ArticleCategory::factory()->create();
        $article = Article::factory()->create(['article_category_id' => $category->id, 'title' => 'مقاله اصلی']);
        $related = Article::factory()->create(['article_category_id' => $category->id, 'title' => 'مقاله مرتبط']);
        Article::factory()->create(['title' => 'مقاله بی‌ربط']);

        $response = $this->get(route('blog.show', $article));

        $response->assertOk()->assertSee($related->title);

        $relatedIds = $article->related()->pluck('id')->all();

        $this->assertContains($related->id, $relatedIds);
        $this->assertNotContains(Article::where('title', 'مقاله بی‌ربط')->value('id'), $relatedIds);
    }

    public function test_article_html_is_sanitised_by_the_model(): void
    {
        $article = Article::factory()->create([
            'body' => '<p>متن سالم</p><script>alert(1)</script><img src="x" onerror="alert(1)">',
        ]);

        $body = $article->refresh()->body;

        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringContainsString('متن سالم', $body);

        $this->assertStringNotContainsString('onerror', $article->body);
        $this->assertStringNotContainsString('<script', (string) $article->body);
    }
}
