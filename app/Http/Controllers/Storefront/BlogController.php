<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\StoreSetting;
use App\Models\Tag;
use App\Seo\SeoData;
use App\Seo\SeoManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Public blog: index, category, tag and article pages.
 *
 * Only articles whose status and publication date make them public are ever
 * queried; drafts and future posts return 404 exactly like unpublished
 * products do.
 */
class BlogController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request, SeoManager $seo): View
    {
        $term = trim((string) $request->string('q'));
        $categorySlug = trim((string) $request->string('category'));

        $query = Article::query()->published()->with(['category', 'author', 'tags']);

        if ($term !== '') {
            $query->where(function (Builder $inner) use ($term) {
                $inner->where('title', 'like', '%'.$term.'%')
                    ->orWhere('excerpt', 'like', '%'.$term.'%')
                    ->orWhere('body', 'like', '%'.$term.'%');
            });
        }

        $activeCategory = null;

        if ($categorySlug !== '') {
            $activeCategory = ArticleCategory::query()->where('slug', $categorySlug)->first();
            abort_if($activeCategory === null, 404);

            $query->whereIn('article_category_id', $activeCategory->listingIds());
        }

        $articles = $query->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $resolved = $seo->blogIndex($articles->getCollection());

        // A search or a filtered listing duplicates other pages; it must stay
        // crawlable but out of the index.
        if ($term !== '' || $activeCategory !== null) {
            $resolved->robotsIndex = false;
        }

        return $this->listing(
            articles: $articles,
            seoData: $resolved,
            heading: $activeCategory?->name ?? 'مجله '.$this->storeName(),
            intro: $activeCategory?->description ?? 'راهنماها و مقالات آموزشی درباره انتخاب، نگهداری و استایل عینک.',
            activeCategory: $activeCategory,
            activeTag: null,
            term: $term,
        );
    }

    public function category(ArticleCategory $category, SeoManager $seo): View
    {
        abort_unless($category->is_active, 404);

        $articles = Article::query()
            ->published()
            ->with(['category', 'author', 'tags'])
            ->whereIn('article_category_id', $category->listingIds())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return $this->listing(
            articles: $articles,
            seoData: $seo->blogCategory($category, $articles->getCollection()),
            heading: $category->name,
            intro: (string) ($category->description ?: 'مقالات دسته '.$category->name.'.'),
            activeCategory: $category,
            activeTag: null,
            term: '',
        );
    }

    public function tag(Tag $tag, SeoManager $seo): View
    {
        $articles = Article::query()
            ->published()
            ->with(['category', 'author', 'tags'])
            ->whereHas('tags', fn (Builder $query) => $query->where('tags.id', $tag->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return $this->listing(
            articles: $articles,
            seoData: $seo->blogTag($tag, $articles->getCollection()),
            heading: 'برچسب: '.$tag->name,
            intro: 'مقالاتی که با برچسب «'.$tag->name.'» منتشر شده‌اند.',
            activeCategory: null,
            activeTag: $tag,
            term: '',
        );
    }

    public function show(Article $article, SeoManager $seo): View
    {
        abort_unless($article->isPublished(), 404);

        $article->load(['category', 'author', 'tags']);
        $articleFaqs = $article->faqs()->active()->get();

        // A read is not a content change: keep `updated_at` meaningful for SEO.
        Article::withoutTimestamps(fn () => $article->increment('view_count'));
        $article->view_count = (int) $article->view_count + 1;

        $previous = Article::query()->published()
            ->where('published_at', '<', $article->published_at)
            ->orderByDesc('published_at')
            ->first(['id', 'title', 'slug', 'published_at']);

        $next = Article::query()->published()
            ->where('published_at', '>', $article->published_at)
            ->orderBy('published_at')
            ->first(['id', 'title', 'slug', 'published_at']);

        return view('blog.show', [
            'article' => $article,
            'related' => $article->related(3),
            'relatedProducts' => $article->relatedProducts(3),
            'latest' => $this->latest(5),
            'popular' => $this->popular(5),
            'previous' => $previous,
            'next' => $next,
            'articleFaqs' => $articleFaqs,
            'seo' => $seo->article($article, $articleFaqs),
            'preview' => false,
        ]);
    }

    /** @param  LengthAwarePaginator<int, Article>  $articles */
    private function listing(
        $articles,
        SeoData $seoData,
        string $heading,
        string $intro,
        ?ArticleCategory $activeCategory,
        ?Tag $activeTag,
        string $term,
    ): View {
        return view('blog.index', [
            'articles' => $articles,
            'heading' => $heading,
            'intro' => $intro,
            'categories' => $this->categoryTree(),
            'tags' => Tag::popular(20),
            'popular' => $this->popular(5),
            'latest' => $this->latest(5),
            'activeCategory' => $activeCategory,
            'activeTag' => $activeTag,
            'term' => $term,
            'seo' => $seoData,
        ]);
    }

    /** @return Collection<int, ArticleCategory> */
    private function categoryTree()
    {
        return ArticleCategory::query()
            ->active()
            ->roots()
            ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('position')])
            ->withCount(['articles' => fn (Builder $query) => $query->published()])
            ->orderBy('position')
            ->get();
    }

    /** @return Collection<int, Article> */
    private function popular(int $limit)
    {
        return Article::query()
            ->published()
            ->with('category')
            ->orderByDesc('view_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'excerpt', 'featured_image', 'published_at', 'view_count', 'reading_minutes', 'article_category_id']);
    }

    /** @return Collection<int, Article> */
    private function latest(int $limit)
    {
        return Article::query()
            ->published()
            ->with('category')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'excerpt', 'featured_image', 'published_at', 'view_count', 'reading_minutes', 'article_category_id']);
    }

    private function storeName(): string
    {
        return (string) StoreSetting::get('store_name', config('app.name'));
    }
}
