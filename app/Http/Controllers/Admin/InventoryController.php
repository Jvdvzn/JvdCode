<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with(['category', 'variants']);

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('sku', 'like', '%'.$term.'%'));
        }

        if ($request->boolean('low_only')) {
            $query->whereColumn('stock', '<=', 'low_stock_threshold');
        }

        return view('admin.inventory.index', [
            'products' => $query->orderBy('stock')->paginate(25)->withQueryString(),
            'filters' => $request->only(['q', 'low_only']),
        ]);
    }

    /**
     * Set an absolute stock level for a product or one of its variants. The
     * ledger entry is written by InventoryService so the movement history and
     * the stock column can never disagree.
     */
    public function adjust(Request $request): RedirectResponse
    {
        $this->authorize('adjustStock', Product::class);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'new_level' => ['required', 'integer', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);

        $variant = null;

        if (! empty($validated['variant_id'])) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->find($validated['variant_id']);

            if ($variant === null) {
                return back()->withErrors(['variant_id' => 'تنوع انتخاب‌شده متعلق به این محصول نیست.']);
            }
        }

        $this->inventory->setLevel(
            $product,
            $variant,
            (int) $validated['new_level'],
            $request->user()->id,
            $validated['note'] ?? null,
        );

        AdminActivityLog::record('inventory.adjusted', $product, [
            'variant_id' => $variant?->id,
            'new_level' => (int) $validated['new_level'],
        ]);

        return back()->with('status', 'موجودی به‌روزرسانی شد.');
    }

    public function movements(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = InventoryMovement::query()->with(['product', 'variant', 'user']);

        if ($request->filled('product')) {
            $query->where('product_id', $request->integer('product'));
        }

        return view('admin.inventory.movements', [
            'movements' => $query->latest()->paginate(40)->withQueryString(),
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['product']),
        ]);
    }
}
