<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $wishlist = $request->user()->wishlist()->firstOrCreate([]);

        return view('wishlist.index', [
            'items' => $wishlist->items()
                ->with(['product.primaryImage', 'product.brand'])
                ->latest()
                ->paginate(24),
        ]);
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $wishlist = $request->user()->wishlist()->firstOrCreate([]);

        $existing = $wishlist->items()->where('product_id', $product->id)->first();

        if ($existing !== null) {
            $existing->delete();
            $added = false;
            $message = 'از علاقه‌مندی‌ها حذف شد.';
        } else {
            $wishlist->items()->create(['product_id' => $product->id]);
            $added = true;
            $message = 'به علاقه‌مندی‌ها اضافه شد.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'added' => $added,
                'message' => $message,
                'count' => $wishlist->items()->count(),
            ]);
        }

        return back()->with('status', $message);
    }
}
