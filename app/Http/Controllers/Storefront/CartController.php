<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Services\ShippingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cart endpoints.
 *
 * Quantity, price and stock are always resolved server-side; the request only
 * carries an intent (product, variant, quantity). Both a JSON response for the
 * Alpine drawer and a redirect for no-JS use are supported.
 */
class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly ShippingService $shipping,
    ) {}

    public function index(): View
    {
        return view('cart.index', $this->summary() + [
            'suggestions' => Product::query()
                ->active()
                ->featured()
                ->with(['primaryImage', 'brand'])
                ->limit(4)
                ->get(),
        ]);
    }

    /** Feeds the slide-over drawer; deliberately read-only. */
    public function drawer(): JsonResponse
    {
        $items = $this->cart->items();

        return response()->json([
            'count' => $this->cart->count(),
            'subtotal' => $this->cart->subtotal(),
            'items' => $items->map(fn (CartItem $item) => [
                'id' => $item->id,
                'name' => $item->product?->name,
                'variant' => $item->variant?->name,
                'url' => $item->product?->path(),
                'thumb' => $item->product?->thumbnailUrl(),
                'quantity' => $item->quantity,
                'unit_price' => (int) $item->unit_price,
                'unit_price_formatted' => number_format((int) $item->unit_price),
                'has_lenses' => $item->hasLenses(),
            ])->all(),
        ]);
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $product = Product::query()->where('is_active', true)->find($validated['product_id']);

        if ($product === null) {
            return $this->respond($request, false, 'این محصول در دسترس نیست.');
        }

        $result = $this->cart->add(
            $product,
            $validated['variant_id'] ?? null,
            (int) ($validated['quantity'] ?? 1),
        );

        return $this->respond($request, $result['success'], $result['message']);
    }

    /** Add the item, then go straight to checkout. */
    public function buyNow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $product = Product::query()->where('is_active', true)->find($validated['product_id']);

        if ($product === null) {
            return back()->withErrors(['cart' => 'این محصول در دسترس نیست.']);
        }

        $result = $this->cart->add(
            $product,
            $validated['variant_id'] ?? null,
            (int) ($validated['quantity'] ?? 1),
        );

        if (! $result['success']) {
            return back()->withErrors(['cart' => $result['message']]);
        }

        return redirect()->route('checkout.show');
    }

    public function update(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authoriseItem($item);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $result = $this->cart->updateQuantity($item->id, (int) $validated['quantity']);

        return $this->respond($request, $result['success'], $result['message']);
    }

    public function remove(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authoriseItem($item);

        $result = $this->cart->remove($item->id);

        return $this->respond($request, $result['success'], $result['message']);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $this->cart->clear();

        return $this->respond($request, true, 'سبد خرید خالی شد.');
    }

    public function applyCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $result = $this->cart->quoteCoupon($validated['code']);

        if ($result['error'] !== null) {
            return $this->respond($request, false, $result['error']);
        }

        $request->session()->put('cart_coupon', $result['coupon']->code);

        return $this->respond(
            $request,
            true,
            'کد تخفیف اعمال شد: '.number_format($result['discount']).' تومان',
        );
    }

    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget('cart_coupon');

        return $this->respond($request, true, 'کد تخفیف حذف شد.');
    }

    /* ------------------------------------------------------------ */

    /**
     * A cart line may only be touched by the cart that owns it — a customer
     * cannot mutate another session's item by guessing its id.
     */
    private function authoriseItem(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cart->cart()->id, 404);
    }

    /** @return array<string, mixed> */
    private function summary(): array
    {
        $cart = $this->cart->cart();
        $items = $this->cart->items();
        $subtotal = $this->cart->subtotal();

        $couponCode = session('cart_coupon');
        $discount = 0;
        $coupon = null;
        $couponError = null;

        if (is_string($couponCode) && $couponCode !== '') {
            $quote = $this->cart->quoteCoupon($couponCode);

            if ($quote['error'] !== null) {
                // The cart changed under the coupon — drop it rather than
                // showing a discount that checkout would refuse.
                session()->forget('cart_coupon');
                $couponError = $quote['error'];
            } else {
                $coupon = $quote['coupon'];
                $discount = $quote['discount'];
            }
        }

        $afterDiscount = max(0, $subtotal - $discount);

        $methods = $this->shipping->methods();

        return [
            'cart' => $cart,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'couponCode' => $coupon !== null ? $coupon->code : null,
            'couponError' => $couponError,
            'freeThreshold' => $this->shipping->freeThreshold(),
            'shippingMethods' => $methods,
            'shippingEstimates' => collect($methods)
                ->map(fn (array $method, string $key) => $this->shipping->feeFor($key, $afterDiscount))
                ->all(),
        ];
    }

    private function respond(Request $request, bool $success, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'count' => $this->cart->count(),
                'subtotal' => $this->cart->subtotal(),
                'subtotal_formatted' => number_format($this->cart->subtotal()),
            ], $success ? 200 : 422);
        }

        $redirect = redirect()->back();

        return $success
            ? $redirect->with('status', $message)
            : $redirect->withErrors(['cart' => $message]);
    }
}
