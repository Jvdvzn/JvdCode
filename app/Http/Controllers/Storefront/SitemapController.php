<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * XML sitemap built from the live catalogue.
 *
 * Every entry is generated through a named route, so the sitemap cannot drift
 * from the storefront's routing. Every query reuses the model's public scopes,
 * so inactive, unpublished and soft-deleted rows never reach it.
 *
 * Listing pages are only listed while they have something to show: a category,
 * brand or collection without an active product is a thin page and is left to
 * the noindex directive the catalogue sets for empty results.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        return response()->view('sitemap', [
            'entries' => $this->entries(),
        ], 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function entries(): array
    {
        return [
            ...$this->staticEntries(),
            ...$this->categoryEntries(),
            ...$this->brandEntries(),
            ...$this->collectionEntries(),
            ...$this->productEntries(),
            ...$this->blogEntries(),
            ...$this->blogCategoryEntries(),
            ...$this->tagEntries(),
            ...$this->articleEntries(),
            ...$this->pageEntries(),
        ];
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function staticEntries(): array
    {
        $latestProduct = Product::query()->active()->max('updated_at');
        $latestHomepageBlock = HomepageSection::query()->max('updated_at');

        return [
            [
                'loc' => route('home'),
                'lastmod' => $this->newest([$latestProduct, $latestHomepageBlock]),
            ],
            [
                'loc' => route('catalog.index'),
                'lastmod' => $this->newest([$latestProduct]),
            ],
            [
                'loc' => route('contact'),
                'lastmod' => null,
            ],
        ];
    }

    /**
     * Category pages are query-string routes (the catalogue filters by
     * `?category=`), so the sitemap lists exactly the URL the storefront links
     * to instead of inventing a second, prettier URL for the same content.
     *
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function categoryEntries(): array
    {
        $categories = Category::query()->active()->orderBy('position')->orderBy('id')->get();
        $latestByCategory = $this->newestProductUpdates('category_id');

        $entries = [];

        foreach ($categories as $category) {
            // A parent listing also shows the products of its subcategories.
            $productTimestamps = collect([$category->id])
                ->merge($categories->where('parent_id', $category->id)->pluck('id'))
                ->map(fn (int $id) => $latestByCategory[$id] ?? null)
                ->filter()
                ->values();

            if ($productTimestamps->isEmpty()) {
                continue;
            }

            $entries[] = [
                'loc' => route('catalog.index', ['category' => $category->slug]),
                'lastmod' => $this->newest([
                    $category->updated_at?->toDateTimeString(),
                    $productTimestamps->max(),
                ]),
            ];
        }

        return $entries;
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function brandEntries(): array
    {
        $latestByBrand = $this->newestProductUpdates('brand_id');

        return Brand::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (Brand $brand) => isset($latestByBrand[$brand->id]))
            ->map(fn (Brand $brand) => [
                'loc' => route('brand.show', $brand),
                'lastmod' => $this->newest([
                    $brand->updated_at?->toDateTimeString(),
                    $latestByBrand[$brand->id],
                ]),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function collectionEntries(): array
    {
        $latestByCollection = $this->newestProductUpdates('collection_id');

        return Collection::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (Collection $collection) => isset($latestByCollection[$collection->id]))
            ->map(fn (Collection $collection) => [
                'loc' => route('collection.show', $collection),
                'lastmod' => $this->newest([
                    $collection->updated_at?->toDateTimeString(),
                    $latestByCollection[$collection->id],
                ]),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function productEntries(): array
    {
        return Product::query()
            ->active()
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->map(fn (Product $product) => [
                'loc' => route('product.show', $product),
                'lastmod' => $product->updated_at,
            ])
            ->all();
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function blogEntries(): array
    {
        return [[
            'loc' => route('blog.index'),
            'lastmod' => $this->newest([Article::query()->published()->max('updated_at')]),
        ]];
    }

    /**
     * Only categories that actually contain a published article are listed;
     * empty archives are thin pages.
     *
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function blogCategoryEntries(): array
    {
        $latestByCategory = Article::query()
            ->published()
            ->whereNotNull('article_category_id')
            ->selectRaw('article_category_id AS catalogue_id, MAX(updated_at) AS latest')
            ->groupBy('article_category_id')
            ->get()
            ->mapWithKeys(fn (Article $article) => [
                (int) $article->getAttribute('catalogue_id') => (string) $article->getAttribute('latest'),
            ])
            ->all();

        return ArticleCategory::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (ArticleCategory $category) => isset($latestByCategory[$category->id]))
            ->map(fn (ArticleCategory $category) => [
                'loc' => route('blog.category', $category),
                'lastmod' => $this->newest([
                    $category->updated_at?->toDateTimeString(),
                    $latestByCategory[$category->id],
                ]),
            ])
            ->values()
            ->all();
    }

    /**
     * Tag archives are only worth submitting once they collect more than one
     * article; a single-article tag duplicates the article itself.
     *
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function tagEntries(): array
    {
        return Tag::query()
            ->whereHas('articles', fn ($query) => $query->published())
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->get()
            ->filter(fn (Tag $tag) => $tag->articles_count >= 2)
            ->map(fn (Tag $tag) => [
                'loc' => route('blog.tag', $tag),
                'lastmod' => null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function articleEntries(): array
    {
        return Article::query()
            ->published()
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->map(fn (Article $article) => [
                'loc' => route('blog.show', $article),
                'lastmod' => $article->updated_at,
            ])
            ->all();
    }

    /**
     * @return array<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function pageEntries(): array
    {
        return Page::query()
            ->published()
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->map(fn (Page $page) => [
                'loc' => route('page.show', $page),
                'lastmod' => $page->updated_at,
            ])
            ->all();
    }

    /**
     * Newest `updated_at` of the active products for one catalogue dimension.
     *
     * @param  'category_id'|'brand_id'|'collection_id'  $column
     * @return array<int, string> dimension id => latest product update
     */
    private function newestProductUpdates(string $column): array
    {
        return Product::query()
            ->active()
            ->whereNotNull($column)
            ->selectRaw($column.' AS catalogue_id, MAX(updated_at) AS latest')
            ->groupBy($column)
            ->get()
            ->mapWithKeys(fn (Product $product) => [
                (int) $product->getAttribute('catalogue_id') => (string) $product->getAttribute('latest'),
            ])
            ->all();
    }

    /**
     * Newest of the given timestamps, or null when nothing dates the page.
     *
     * @param  array<int, mixed>  $timestamps
     */
    private function newest(array $timestamps): ?Carbon
    {
        $timestamps = array_filter($timestamps, fn ($timestamp) => $timestamp !== null && $timestamp !== '');

        return $timestamps === [] ? null : Carbon::parse(max($timestamps));
    }
}
