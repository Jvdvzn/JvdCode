<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ProductReview::class);

        $query = ProductReview::query()->with(['product', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('admin.reviews.index', [
            'reviews' => $query->latest()->paginate(20)->withQueryString(),
            'statuses' => collect(ReviewStatus::cases())
                ->mapWithKeys(fn (ReviewStatus $status) => [$status->value => $status->label()])
                ->all(),
            'filters' => $request->only(['status']),
        ]);
    }

    /**
     * Moderate a review. Approving recalculates the product's aggregate rating
     * from approved rows only, so a rejected review never influences it.
     */
    public function update(Request $request, ProductReview $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ReviewStatus::class)],
            'admin_reply' => ['nullable', 'string', 'max:2000'],
        ]);

        $review->update([
            'status' => $validated['status'],
            'admin_reply' => $validated['admin_reply'] ?? null,
            'replied_at' => filled($validated['admin_reply'] ?? null) ? now() : null,
        ]);

        $this->recalculateProductRating($review->product_id);

        AdminActivityLog::record('review.moderated', $review, ['status' => $validated['status']]);

        return back()->with('status', 'نظر بررسی شد.');
    }

    private function recalculateProductRating(int $productId): void
    {
        $aggregate = ProductReview::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved)
            ->selectRaw('COALESCE(AVG(rating), 0) AS average, COUNT(*) AS total')
            ->first();

        Product::query()->whereKey($productId)->update([
            'rating_avg' => round((float) ($aggregate->average ?? 0), 2),
            'rating_count' => (int) ($aggregate->total ?? 0),
        ]);
    }
}
