<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ErrorSeverity;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\ErrorEvent;
use App\Services\CartService;
use App\Services\CheckoutException;
use App\Services\CheckoutService;
use App\Services\Monitoring\ErrorMonitor;
use App\Services\ShippingService;
use App\Support\Money;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly ShippingService $shipping,
        private readonly CheckoutService $checkout,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'سبد خرید شما خالی است.']);
        }

        [$subtotal, $discount, $coupon, $couponError] = $this->basketFigures($request);
        $afterDiscount = max(0, $subtotal - $discount);

        $methods = collect($this->shipping->methods())
            ->map(fn (array $method, string $key) => $method + [
                'key' => $key,
                'applied_fee' => $this->shipping->feeFor($key, $afterDiscount),
            ])
            ->all();

        return view('checkout.show', [
            'items' => $this->cart->items(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'couponError' => $couponError,
            'shippingMethods' => $methods,
            'freeThreshold' => $this->shipping->freeThreshold(),
            'defaultAddress' => $request->user()?->defaultAddress,
            'addresses' => $request->user()?->addresses()->orderByDesc('is_default')->get() ?? collect(),
            'provinces' => $this->provinces(),
        ]);
    }

    public function place(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! Persian::isValidMobile((string) $value)) {
                    $fail('شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.');
                }
            }],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:12', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && ! Persian::isValidPostalCode((string) $value)) {
                    $fail('کد پستی باید ۱۰ رقم باشد.');
                }
            }],
            'address' => ['required', 'string', 'max:1000'],
            'shipping_method' => ['required', 'string', 'max:40'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);

        if (! $this->shipping->isValidMethod($validated['shipping_method'])) {
            return back()
                ->withInput()
                ->withErrors(['shipping_method' => 'روش ارسال انتخاب‌شده معتبر نیست.']);
        }

        try {
            ['order' => $order] = $this->checkout->place($validated);
        } catch (CheckoutException $exception) {
            app(ErrorMonitor::class)->recordHandled(
                $exception,
                module: 'checkout',
                severity: ErrorSeverity::Warning,
                source: ErrorEvent::SOURCE_CHECKOUT,
            );

            return back()->withInput()->withErrors(['checkout' => $exception->getMessage()]);
        }

        // Guests have no account to authenticate against, so the result and
        // payment pages trust a short-lived session ticket instead.
        $request->session()->push('guest_orders', $order->id);
        $request->session()->forget('cart_coupon');

        return redirect()->route('payment.result', $order);
    }

    /**
     * Read-only figures for the sidebar. Nothing here is trusted by the
     * placement path — CheckoutService recomputes all of it.
     *
     * @return array{0: int, 1: int, 2: ?Coupon, 3: ?string}
     */
    private function basketFigures(Request $request): array
    {
        $subtotal = $this->cart->subtotal();
        $code = session('cart_coupon');

        if (! is_string($code) || $code === '') {
            return [$subtotal, 0, null, null];
        }

        $quote = $this->cart->quoteCoupon($code);

        if ($quote['error'] !== null) {
            return [$subtotal, 0, null, $quote['error']];
        }

        return [$subtotal, $quote['discount'], $quote['coupon'], null];
    }

    /** @return array<string, string> */
    private function provinces(): array
    {
        return [
            'آذربایجان شرقی' => 'آذربایجان شرقی',
            'آذربایجان غربی' => 'آذربایجان غربی',
            'اردبیل' => 'اردبیل',
            'اصفهان' => 'اصفهان',
            'البرز' => 'البرز',
            'ایلام' => 'ایلام',
            'بوشهر' => 'بوشهر',
            'تهران' => 'تهران',
            'چهارمحال و بختیاری' => 'چهارمحال و بختیاری',
            'خراسان جنوبی' => 'خراسان جنوبی',
            'خراسان رضوی' => 'خراسان رضوی',
            'خراسان شمالی' => 'خراسان شمالی',
            'خوزستان' => 'خوزستان',
            'زنجان' => 'زنجان',
            'سمنان' => 'سمنان',
            'سیستان و بلوچستان' => 'سیستان و بلوچستان',
            'فارس' => 'فارس',
            'قزوین' => 'قزوین',
            'قم' => 'قم',
            'کردستان' => 'کردستان',
            'کرمان' => 'کرمان',
            'کرمانشاه' => 'کرمانشاه',
            'کهگیلویه و بویراحمد' => 'کهگیلویه و بویراحمد',
            'گلستان' => 'گلستان',
            'گیلان' => 'گیلان',
            'لرستان' => 'لرستان',
            'مازندران' => 'مازندران',
            'مرکزی' => 'مرکزی',
            'هرمزگان' => 'هرمزگان',
            'همدان' => 'همدان',
            'یزد' => 'یزد',
        ];
    }

    /** Human price helper for the Blade sidebar. */
    protected function money(int $amount): string
    {
        return Money::withUnit($amount);
    }
}
