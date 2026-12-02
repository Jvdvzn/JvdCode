<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Product;
use App\Models\ProductReview;
use App\Seo\SeoManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductController extends Controller
{
    /** Session key holding the browsing trail (guest and signed-in alike). */
    public const RECENT_KEY = 'recently_viewed';

    public function show(Request $request, Product $product, SeoManager $seo): View
    {
        $this->ensurePubliclyVisible($product);

        $product->load([
            'images',
            'brand',
            'category.parent',
            'activeVariants.attributeValues.attribute',
        ]);

        $this->recordView($request, $product);

        // A page view is not a content change: bumping `updated_at` here would
        // make the sitemap's <lastmod> meaningless.
        Product::withoutTimestamps(fn () => $product->increment('view_count'));

        $productFaqs = $product->faqs()->active()->get();

        return view('product.show', [
            'seo' => $seo->product($product, $productFaqs),
            'productFaqs' => $productFaqs,
            'product' => $product,
            'articles' => Article::relatedToProduct($product, 3),
            'related' => $this->related($product),
            'recentlyViewed' => $this->recentlyViewed($product),
            'reviews' => $product->approvedReviews()->with('user')->latest()->paginate(5),
            'reviewSummary' => [
                'average' => round((float) $product->rating_avg, 1),
                'count' => (int) $product->rating_count,
                'breakdown' => $this->ratingBreakdown($product),
            ],
            'canReview' => $this->canReview($request, $product),
        ]);
    }

    /**
     * Accept a customer review. It waits for moderation, so the public rating
     * is never moved by an unverified submission.
     */
    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        $this->ensurePubliclyVisible($product);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $this->canReview($request, $product)) {
            return back()->withErrors([
                'review' => 'شما قبلاً برای این محصول نظر ثبت کرده‌اید.',
            ]);
        }

        ProductReview::create($validated + [
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'status' => ReviewStatus::Pending,
        ]);

        return back()->with('status', 'نظر شما ثبت شد و پس از بررسی منتشر می‌شود.');
    }

    /**
     * Push the product to the front of the session trail, keeping it bounded.
     */
    private function recordView(Request $request, Product $product): void
    {
        $history = collect($request->session()->get(self::RECENT_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $product->id)
            ->prepend($product->id)
            ->take(12)
            ->values()
            ->all();

        $request->session()->put(self::RECENT_KEY, $history);
    }

    /** @return Collection<int, Product> */
    private function recentlyViewed(Product $product): Collection
    {
        $ids = collect(session(self::RECENT_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $product->id)
            ->take(8)
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->active()
            ->whereIn('id', $ids)
            ->with(['primaryImage', 'brand'])
            ->get()
            ->sortBy(fn (Product $item) => $ids->search($item->id))
            ->values();
    }

    /**
     * Curated relations first; fall back to the same category so the block is
     * never empty on a young catalogue.
     *
     * @return Collection<int, Product>
     */
    private function related(Product $product): Collection
    {
        $curated = $product->related()
            ->where('products.is_active', true)
            ->with(['primaryImage', 'brand'])
            ->limit(8)
            ->get();

        if ($curated->isNotEmpty()) {
            return $curated;
        }

        return Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['primaryImage', 'brand'])
            ->inRandomOrder()
            ->limit(8)
            ->get();
    }

    /** @return array<int, int> rating => count */
    private function ratingBreakdown(Product $product): array
    {
        $rows = ProductReview::query()
            ->where('product_id', $product->id)
            ->where('status', 'approved')
            ->selectRaw('rating, COUNT(*) AS total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $breakdown = [];

        for ($rating = 5; $rating >= 1; $rating--) {
            $breakdown[$rating] = (int) ($rows[$rating] ?? 0);
        }

        return $breakdown;
    }

    /**
     * Mirrors the `active()` scope the catalogue uses: a product that is
     * scheduled for a future date is not public yet, even when it is flagged
     * active, so its detail page must not be reachable (or indexable).
     */
    private function ensurePubliclyVisible(Product $product): void
    {
        $isPublished = $product->published_at === null || $product->published_at->lte(now());

        abort_unless($product->is_active && $isPublished, 404);
    }

    /** Only a signed-in customer who has not already reviewed may write one. */
    public function canReview(Request $request, Product $product): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        return ! ProductReview::query()
            ->where('product_id', $product->id)
            ->where('user_id', $user->id)
            ->exists();
    }
}
