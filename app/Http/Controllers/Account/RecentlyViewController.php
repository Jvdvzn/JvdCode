<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\ProductController;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RecentlyViewController extends Controller
{
    public function index(Request $request): View
    {
        $ids = collect($request->session()->get(ProductController::RECENT_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->take(24)
            ->values();

        $products = $ids->isEmpty()
            ? collect()
            : Product::query()
                ->active()
                ->whereIn('id', $ids)
                ->with(['primaryImage', 'brand'])
                ->get()
                ->sortBy(fn (Product $product) => $ids->search($product->id))
                ->values();

        return view('account.recently-viewed', ['products' => $products]);
    }
}
