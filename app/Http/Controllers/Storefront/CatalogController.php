<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Seo\SeoManager;
use App\Support\Money;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catalogue listing with database-backed filtering.
 *
 * Every filter is reflected in the URL so a filtered view is shareable and
 * survives the back button. Search text is matched against the normalised
 * `search_text` column, which the observers keep in sync with the Persian
 * spelling variants a customer might type.
 */
class CatalogController extends Controller
{
    private const PER_PAGE = 24;

    private const SORTS = [
        'newest' => 'جدیدترین',
        'price_asc' => 'ارزان‌ترین',
        'price_desc' => 'گران‌ترین',
        'popular' => 'محبوب‌ترین',
        'rating' => 'بهترین امتیاز',
    ];

    /**
     * Query parameters that produce a variant of a listing rather than a page
     * of its own. Those views stay crawlable but must not be indexed, so the
     * clean category page keeps all the ranking signals.
     */
    private const FACET_PARAMETERS = [
        'q', 'brand', 'gender', 'min_price', 'max_price', 'in_stock', 'on_sale', 'sort',
    ];

    public function index(Request $request, SeoManager $seo): View
    {
        $query = $this->filteredQuery($request);
        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        $activeCategory = $request->filled('category')
            ? Category::query()
                ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('position')])
                ->where('slug', (string) $request->string('category'))
                ->first()
            : null;

        $categoryFaqs = $activeCategory !== null ? $activeCategory->faqs()->active()->get() : collect();
        $categoryArticles = $activeCategory !== null ? Article::relatedToCategory($activeCategory, 3) : collect();

        $seoData = $seo->catalog($activeCategory, max(1, $request->integer('page')), $products->getCollection(), $categoryFaqs);

        // Faceted and empty result sets are functional views: crawlable, but
        // they must not compete with the clean category page.
        if ($this->isFaceted($request) || $products->total() === 0) {
            $seoData->robotsIndex = false;
            $seoData->robotsFollow = true;
        }

        return view('catalog.index', [
            'products' => $products,
            'categories' => $this->categoryTree(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('position')->get(),
            'sorts' => self::SORTS,
            'priceBounds' => $this->priceBounds(),
            'heading' => $this->heading($request),
            'activeCategory' => $activeCategory,
            'categoryFaqs' => $categoryFaqs,
            'categoryArticles' => $categoryArticles,
            'seo' => $seoData,
        ]);
    }

    public function search(Request $request, SeoManager $seo): View
    {
        $term = (string) $request->string('q');

        $query = $this->filteredQuery($request);

        return view('catalog.index', [
            'products' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'categories' => $this->categoryTree(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('position')->get(),
            'sorts' => self::SORTS,
            'priceBounds' => $this->priceBounds(),
            'heading' => $term !== '' ? 'نتیجه جست‌وجو برای «'.$term.'»' : 'جست‌وجو',
            'activeCategory' => null,
            'seo' => $seo->search(),
        ]);
    }

    /**
     * Lightweight autocomplete feed for the header search field.
     * Returns only what the dropdown renders: no prices are trusted here, the
     * product page resolves them.
     */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->string('q'));

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $normalised = Persian::normalize($term);

        $products = Product::query()
            ->active()
            ->where(fn (Builder $inner) => $inner
                ->where('search_text', 'like', '%'.$normalised.'%')
                ->orWhere('sku', 'like', '%'.$normalised.'%'))
            ->with('primaryImage')
            ->orderByDesc('sales_count')
            ->limit(6)
            ->get();

        return response()->json([
            'results' => $products->map(fn (Product $product) => [
                'name' => $product->name,
                'url' => $product->path(),
                'thumb' => $product->thumbnailUrl(),
                'price' => Money::format($product->price),
            ])->all(),
        ]);
    }

    public function brand(Brand $brand, SeoManager $seo): View
    {
        abort_unless($brand->is_active, 404);

        $brandArticles = Article::relatedToBrand($brand, 3);

        $products = Product::query()
            ->active()
            ->where('brand_id', $brand->id)
            ->with(['primaryImage', 'brand', 'category', 'activeVariants'])
            ->orderByDesc('published_at')
            ->paginate(self::PER_PAGE);

        return view('catalog.index', [
            'products' => $products,
            'categories' => $this->categoryTree(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('position')->get(),
            'sorts' => self::SORTS,
            'priceBounds' => $this->priceBounds(),
            'heading' => 'برند '.$brand->name,
            'activeCategory' => null,
            'brandArticles' => $brandArticles,
            'seo' => $seo->brand($brand, $products->getCollection()),
        ]);
    }

    public function collection(Collection $collection, SeoManager $seo): View
    {
        abort_unless($collection->is_active, 404);

        $products = Product::query()
            ->active()
            ->where('collection_id', $collection->id)
            ->with(['primaryImage', 'brand', 'category', 'activeVariants'])
            ->orderByDesc('published_at')
            ->paginate(self::PER_PAGE);

        return view('catalog.index', [
            'products' => $products,
            'categories' => $this->categoryTree(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('position')->get(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('position')->get(),
            'sorts' => self::SORTS,
            'priceBounds' => $this->priceBounds(),
            'heading' => $collection->name,
            'activeCategory' => null,
            'seo' => $seo->collection($collection, $products->getCollection()),
        ]);
    }

    /* ------------------------------------------------------------
       Query building
       ------------------------------------------------------------ */

    private function filteredQuery(Request $request): Builder
    {
        $query = Product::query()
            ->active()
            ->with(['primaryImage', 'brand', 'category', 'activeVariants']);

        $this->applySearch($query, $request);
        $this->applyCategory($query, $request);
        $this->applyBrand($query, $request);
        $this->applyGender($query, $request);
        $this->applyPrice($query, $request);
        $this->applyAvailability($query, $request);
        $this->applySort($query, $request);

        return $query;
    }

    private function applySearch(Builder $query, Request $request): void
    {
        $term = trim((string) $request->string('q'));

        if ($term === '') {
            return;
        }

        $normalised = Persian::normalize($term);

        $query->where(function (Builder $inner) use ($normalised): void {
            $inner->where('search_text', 'like', '%'.$normalised.'%')
                ->orWhere('sku', 'like', '%'.$normalised.'%');
        });
    }

    private function applyCategory(Builder $query, Request $request): void
    {
        $slug = (string) $request->string('category');

        if ($slug === '') {
            return;
        }

        $category = Category::query()->where('slug', $slug)->first();

        if ($category === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        // Include descendants so a parent listing covers its subcategories.
        $ids = $category->children()->pluck('id')->push($category->id)->all();

        $query->whereIn('category_id', $ids);
    }

    private function applyBrand(Builder $query, Request $request): void
    {
        $slugs = array_filter((array) $request->input('brand', []));

        if ($slugs === []) {
            return;
        }

        $query->whereHas('brand', fn (Builder $inner) => $inner->whereIn('slug', $slugs));
    }

    private function applyGender(Builder $query, Request $request): void
    {
        $value = (string) $request->string('gender');

        if (in_array($value, ['men', 'women', 'unisex'], true)) {
            $query->where('gender', $value);
        }
    }

    private function applyPrice(Builder $query, Request $request): void
    {
        $min = $request->integer('min_price');
        $max = $request->integer('max_price');

        if ($min > 0) {
            $query->where('price', '>=', $min);
        }

        if ($max > 0) {
            $query->where('price', '<=', $max);
        }
    }

    private function applyAvailability(Builder $query, Request $request): void
    {
        if ($request->boolean('in_stock')) {
            $query->inStock();
        }

        if ($request->boolean('on_sale')) {
            $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
        }
    }

    private function applySort(Builder $query, Request $request): void
    {
        match ((string) $request->string('sort', 'newest')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('sales_count'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }

    /* ------------------------------------------------------------
       Search engine directives
       ------------------------------------------------------------ */

    /**
     * True when the URL only narrows a listing (filter, sort or search term)
     * instead of identifying a page of its own.
     */
    private function isFaceted(Request $request): bool
    {
        return collect(self::FACET_PARAMETERS)
            ->contains(fn (string $parameter) => $request->filled($parameter));
    }

    /* ------------------------------------------------------------
       Presentation helpers
       ------------------------------------------------------------ */

    /** @return \Illuminate\Support\Collection<int, Category> */
    private function categoryTree()
    {
        return Category::query()
            ->active()
            ->roots()
            ->with(['children' => fn ($inner) => $inner->where('is_active', true)->orderBy('position')])
            ->withCount('products')
            ->orderBy('position')
            ->get();
    }

    /** @return array{min: int, max: int} */
    private function priceBounds(): array
    {
        $row = Product::query()->active()->selectRaw('MIN(price) AS min_price, MAX(price) AS max_price')->first();

        return [
            'min' => (int) ($row->min_price ?? 0),
            'max' => (int) ($row->max_price ?? 0),
        ];
    }

    private function heading(Request $request): string
    {
        $slug = (string) $request->string('category');

        if ($slug !== '') {
            $category = Category::query()->where('slug', $slug)->first();

            if ($category !== null) {
                return $category->name;
            }
        }

        return 'همه محصولات';
    }
}
