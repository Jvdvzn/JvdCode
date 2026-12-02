<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoEntry;
use App\Models\Tag;
use App\Support\Media;
use App\Support\StoreContact;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Resolves a page's SEO head from its real content, then layers an optional
 * administrator override on top.
 *
 * Every storefront controller calls the method for its page and passes the
 * result to the layout, so titles, descriptions, canonicals, robots and JSON-LD
 * are produced in one place instead of being scattered across templates.
 */
class SeoManager
{
    /** @var array<string, SeoEntry|null> */
    private array $entryCache = [];

    private bool $withStructuredData = true;

    /** Resolved once per manager instance (StoreSetting itself is cached). */
    private ?string $resolvedStoreName = null;

    public function __construct(private StructuredData $structuredData) {}

    /** Used by the SEO audit: titles and descriptions only, no JSON-LD. */
    public function withoutStructuredData(): static
    {
        $this->withStructuredData = false;

        return $this;
    }

    public function home(?Collection $faqs = null): SeoData
    {
        $seo = new SeoData(
            key: 'home',
            title: $this->storeName().' | عینک طبی و آفتابی',
            description: $this->sentence(
                (string) StoreContact::tagline(),
                'خرید عینک طبی، آفتابی و فریم از '.$this->storeName().'.',
            ),
            canonical: route('home'),
            breadcrumbs: [['name' => 'خانه', 'url' => route('home')]],
        );

        return $this->finalize($seo, fn () => [
            $this->structuredData->organization(),
            $this->structuredData->website(),
            $this->structuredData->faqPage($faqs ?? collect()),
        ]);
    }

    public function catalog(?Category $category = null, int $page = 1, ?Collection $products = null, ?Collection $faqs = null): SeoData
    {
        $canonical = $this->catalogUrl($category, $page);

        if ($category !== null) {
            $seo = new SeoData(
                key: 'catalog.category:'.$category->slug,
                title: $category->name.' | '.$this->storeName(),
                description: $this->sentence(
                    (string) $category->meta_description,
                    $this->sentence((string) $category->description, 'خرید '.$category->name.' از '.$this->storeName().'.'),
                ),
                canonical: $canonical,
                ogImage: null,
                breadcrumbs: [
                    ['name' => 'خانه', 'url' => route('home')],
                    ['name' => 'فروشگاه', 'url' => route('catalog.index')],
                    ['name' => $category->name, 'url' => $canonical],
                ],
            );
        } else {
            $seo = new SeoData(
                key: 'catalog',
                title: 'فروشگاه عینک طبی و آفتابی | '.$this->storeName(),
                description: 'مجموعه کامل عینک طبی، آفتابی و فریم '.$this->storeName().'. فیلتر بر اساس دسته‌بندی، برند، جنسیت و قیمت.',
                canonical: $canonical,
                breadcrumbs: [
                    ['name' => 'خانه', 'url' => route('home')],
                    ['name' => 'فروشگاه', 'url' => $canonical],
                ],
            );
        }

        return $this->finalize($seo, fn (SeoData $resolved) => array_merge(
            $this->productList($resolved, $products),
            [$this->structuredData->faqPage($faqs ?? collect())],
        ));
    }

    public function search(): SeoData
    {
        $seo = new SeoData(
            key: 'search',
            title: 'جست‌وجو | '.$this->storeName(),
            description: 'جست‌وجوی محصولات در '.$this->storeName().'.',
            canonical: route('search'),
            robotsIndex: false,
            robotsFollow: true,
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'جست‌وجو', 'url' => route('search')],
            ],
        );

        // A real result page for a query still must not compete with the
        // category and product pages it duplicates.
        return $this->finalize($seo, null, applyOverride: false);
    }

    public function brand(Brand $brand, ?Collection $products = null): SeoData
    {
        $seo = new SeoData(
            key: 'brand:'.$brand->id,
            title: 'عینک '.$brand->name.' | '.$this->storeName(),
            description: $this->sentence(
                (string) $brand->description,
                'محصولات برند '.$brand->name.' در '.$this->storeName().'.',
            ),
            canonical: route('brand.show', $brand),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'فروشگاه', 'url' => route('catalog.index')],
                ['name' => $brand->name, 'url' => route('brand.show', $brand)],
            ],
        );

        return $this->finalize($seo, fn (SeoData $resolved) => $this->productList($resolved, $products));
    }

    public function collection(ProductCollection $collection, ?Collection $products = null): SeoData
    {
        $seo = new SeoData(
            key: 'collection:'.$collection->id,
            title: $collection->name.' | '.$this->storeName(),
            description: $this->sentence(
                (string) $collection->description,
                'مجموعه '.$collection->name.' از '.$this->storeName().'.',
            ),
            canonical: route('collection.show', $collection),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'فروشگاه', 'url' => route('catalog.index')],
                ['name' => $collection->name, 'url' => route('collection.show', $collection)],
            ],
        );

        return $this->finalize($seo, fn (SeoData $resolved) => $this->productList($resolved, $products));
    }

    public function product(Product $product, ?Collection $faqs = null): SeoData
    {
        $description = $this->sentence(
            (string) $product->meta_description,
            $this->sentence(
                (string) $product->short_description,
                $product->name.' — خرید آنلاین از '.$this->storeName().'.',
            ),
        );

        $breadcrumbs = [
            ['name' => 'خانه', 'url' => route('home')],
            ['name' => 'فروشگاه', 'url' => route('catalog.index')],
        ];

        if ($product->category !== null) {
            $breadcrumbs[] = [
                'name' => $product->category->name,
                'url' => route('catalog.index', ['category' => $product->category->slug]),
            ];
        }

        $breadcrumbs[] = ['name' => $product->name, 'url' => route('product.show', $product)];

        $seo = new SeoData(
            key: 'product:'.$product->id,
            title: $this->sentence((string) $product->meta_title, $product->name.' | '.$this->storeName()),
            description: $description,
            canonical: route('product.show', $product),
            ogType: 'product',
            ogImage: $product->thumbnailUrl(),
            breadcrumbs: $breadcrumbs,
        );

        return $this->finalize($seo, fn () => [
            $this->structuredData->product($product),
            $this->structuredData->faqPage($faqs ?? collect()),
        ]);
    }

    /** @param  Collection<int, mixed>  $faqs */
    public function page(Page $page, Collection $faqs): SeoData
    {
        $seo = new SeoData(
            key: 'page:'.$page->id,
            title: $this->sentence((string) $page->meta_title, $page->title.' | '.$this->storeName()),
            description: $this->sentence(
                (string) $page->meta_description,
                Str::limit(trim(strip_tags((string) $page->body)), 155),
            ),
            canonical: route('page.show', $page),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => $page->title, 'url' => route('page.show', $page)],
            ],
        );

        return $this->finalize($seo, fn () => [$this->structuredData->faqPage($faqs)]);
    }

    public function blogIndex(?Collection $articles = null): SeoData
    {
        $seo = new SeoData(
            key: 'blog.index',
            title: 'مجله '.$this->storeName().' | راهنمای انتخاب عینک',
            description: 'مقالات آموزشی درباره انتخاب عینک، لنز، مراقبت از چشم و استایل، از '.$this->storeName().'.',
            canonical: route('blog.index'),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'مجله', 'url' => route('blog.index')],
            ],
        );

        return $this->finalize($seo, fn (SeoData $resolved) => $this->articleList($resolved, $articles));
    }

    public function blogCategory(ArticleCategory $category, ?Collection $articles = null): SeoData
    {
        $seo = new SeoData(
            key: 'blog.category:'.$category->id,
            title: $category->name.' | مجله '.$this->storeName(),
            description: $this->sentence(
                (string) $category->description,
                'همه مقالات دسته '.$category->name.' در مجله '.$this->storeName().'.',
            ),
            canonical: route('blog.category', $category),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'مجله', 'url' => route('blog.index')],
                ['name' => $category->name, 'url' => route('blog.category', $category)],
            ],
        );

        return $this->finalize($seo);
    }

    public function blogTag(Tag $tag, ?Collection $articles = null): SeoData
    {
        $seo = new SeoData(
            key: 'blog.tag:'.$tag->id,
            title: 'نوشته‌های '.$tag->name.' | مجله '.$this->storeName(),
            description: 'مقالات با برچسب '.$tag->name.' در مجله '.$this->storeName().'.',
            canonical: route('blog.tag', $tag),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'مجله', 'url' => route('blog.index')],
                ['name' => $tag->name, 'url' => route('blog.tag', $tag)],
            ],
        );

        return $this->finalize($seo, fn (SeoData $resolved) => $this->articleList($resolved, $articles));
    }

    public function article(Article $article, ?Collection $faqs = null): SeoData
    {
        $breadcrumbs = [
            ['name' => 'خانه', 'url' => route('home')],
            ['name' => 'مجله', 'url' => route('blog.index')],
        ];

        if ($article->category !== null) {
            $breadcrumbs[] = [
                'name' => $article->category->name,
                'url' => route('blog.category', $article->category),
            ];
        }

        $breadcrumbs[] = ['name' => $article->title, 'url' => route('blog.show', $article)];

        $seo = new SeoData(
            key: 'blog.article:'.$article->id,
            title: $article->title.' | مجله '.$this->storeName(),
            description: $this->sentence(
                (string) $article->excerpt,
                Str::limit(trim(strip_tags((string) $article->body)), 155),
            ),
            canonical: route('blog.show', $article),
            robotsIndex: $article->isPublished(),
            ogType: 'article',
            ogImage: Media::url($article->featured_image),
            schemaType: 'BlogPosting',
            breadcrumbs: $breadcrumbs,
        );

        return $this->finalize($seo, fn (SeoData $resolved) => [
            $this->structuredData->article($article, $resolved->schemaType ?: 'BlogPosting'),
            $this->structuredData->faqPage($faqs ?? collect()),
        ]);
    }

    public function contact(): SeoData
    {
        $address = StoreContact::address();

        $seo = new SeoData(
            key: 'contact',
            title: 'تماس با ما | '.$this->storeName(),
            description: $address !== null
                ? 'نشانی، تلفن و فرم تماس با '.$this->storeName().' — '.$address
                : 'راه‌های تماس و فرم پیام برای '.$this->storeName().'.',
            canonical: route('contact'),
            breadcrumbs: [
                ['name' => 'خانه', 'url' => route('home')],
                ['name' => 'تماس با ما', 'url' => route('contact')],
            ],
        );

        return $this->finalize($seo, fn () => [$this->structuredData->store()]);
    }

    /** Utility pages (cart, checkout, auth, account). */
    public function fallback(Request $request): SeoData
    {
        $indexable = ! $request->routeIs(
            'account.*', 'cart.*', 'checkout.*', 'login', 'register', 'password.*',
            'wishlist.*', 'configurator.*', 'payment.*', 'prescriptions.*',
        );

        return new SeoData(
            key: 'route:'.($request->route()?->getName() ?? 'unknown'),
            title: $this->storeName().' | عینک طبی و آفتابی',
            description: (string) StoreContact::tagline(),
            canonical: url()->current(),
            robotsIndex: $indexable,
            robotsFollow: $indexable,
        );
    }

    /**
     * ItemList for a product grid, so crawlers understand the cards.
     *
     * @return array<int, array<string, mixed>>
     */
    private function productList(SeoData $seo, ?Collection $products): array
    {
        if ($products === null || $products->isEmpty()) {
            return [];
        }

        return [$this->structuredData->itemList($seo->title, $seo->canonical, $products->take(24), 'product', $seo->description)];
    }

    /**
     * ItemList for an article grid.
     *
     * @return array<int, array<string, mixed>>
     */
    private function articleList(SeoData $seo, ?Collection $articles): array
    {
        if ($articles === null || $articles->isEmpty()) {
            return [];
        }

        return [$this->structuredData->itemList($seo->title, $seo->canonical, $articles->take(24), 'article', $seo->description)];
    }

    private function finalize(SeoData $seo, ?callable $extraNodes = null, bool $applyOverride = true): SeoData
    {
        if ($applyOverride) {
            $entry = $this->entry($seo->key);

            if ($entry !== null) {
                $seo->applyOverride($entry);
            }
        }

        $seo->ogTitle = $seo->ogTitle ?: $seo->title;
        $seo->ogDescription = $seo->ogDescription ?: $seo->description;

        if ($this->withStructuredData) {
            $nodes = [$this->structuredData->webPage($seo), $this->structuredData->breadcrumbs($seo->breadcrumbs)];

            if ($extraNodes !== null) {
                $nodes = array_merge($nodes, $extraNodes($seo));
            }

            $seo->structuredData = $this->structuredData->graph($nodes);
        }

        return $seo;
    }

    private function entry(string $key): ?SeoEntry
    {
        if (! array_key_exists($key, $this->entryCache)) {
            $this->entryCache[$key] = SeoEntry::query()->where('key', $key)->first();
        }

        return $this->entryCache[$key];
    }

    private function catalogUrl(?Category $category, int $page): string
    {
        $parameters = [];

        if ($category !== null) {
            $parameters['category'] = $category->slug;
        }

        if ($page > 1) {
            $parameters['page'] = $page;
        }

        return route('catalog.index', $parameters);
    }

    private function storeName(): string
    {
        return $this->resolvedStoreName ??= StoreContact::name();
    }

    /** First non-empty value, trimmed. */
    private function sentence(string $primary, string $fallback): string
    {
        $primary = trim($primary);

        return $primary !== '' ? $primary : trim($fallback);
    }
}
