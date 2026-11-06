<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Coupon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Coupon::class);

        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withCount('usages')->latest()->paginate(20),
            'types' => collect(CouponType::cases())
                ->mapWithKeys(fn (CouponType $type) => [$type->value => $type->label()])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Coupon::class);

        $validated = $this->validated($request);

        $coupon = Coupon::create($validated);

        AdminActivityLog::record('coupon.created', $coupon, ['code' => $coupon->code]);

        return back()->with('status', 'کد تخفیف ایجاد شد.');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->authorize('update', $coupon);

        $coupon->update($this->validated($request, $coupon));

        AdminActivityLog::record('coupon.updated', $coupon, ['code' => $coupon->code]);

        return back()->with('status', 'کد تخفیف به‌روزرسانی شد.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        if ($coupon->usages()->exists()) {
            // Redeemed coupons are financial history — deactivate, don't erase.
            $coupon->update(['is_active' => false]);

            return back()->with('status', 'این کد استفاده شده است؛ به‌جای حذف غیرفعال شد.');
        }

        $coupon->delete();

        AdminActivityLog::record('coupon.deleted', $coupon, ['code' => $coupon->code]);

        return back()->with('status', 'کد تخفیف حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1'],
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'max_discount_amount' => ['nullable', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // A percentage coupon above 100 would invert the order total.
        if ($validated['type'] === CouponType::Percentage->value && (int) $validated['value'] > 100) {
            abort(redirect()->back()->withInput()->withErrors([
                'value' => 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.',
            ]));
        }

        $validated['code'] = Str::upper(trim($validated['code']));
        $validated['min_order_amount'] = (int) ($validated['min_order_amount'] ?? 0);
        $validated['per_user_limit'] = (int) ($validated['per_user_limit'] ?? 1);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        return $validated;
    }
}
