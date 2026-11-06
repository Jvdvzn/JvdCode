@extends('layouts.admin')

@section('title', 'کدهای تخفیف')
@section('heading', 'کدهای تخفیف')

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">کد</th>
                        <th class="px-4 py-3 text-start font-normal">نوع</th>
                        <th class="px-4 py-3 text-start font-normal">مقدار</th>
                        <th class="px-4 py-3 text-start font-normal">حداقل سفارش</th>
                        <th class="px-4 py-3 text-start font-normal">استفاده</th>
                        <th class="px-4 py-3 text-start font-normal">اعتبار</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-end font-normal"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($coupons as $coupon)
                        <tr class="hover:bg-surface">
                            <td class="num px-4 py-3 text-ink">{{ $coupon->code }}</td>
                            <td class="px-4 py-3 text-muted">{{ $types[$coupon->type->value] ?? $coupon->type->value }}</td>
                            <td class="num px-4 py-3 text-ink">
                                @if ($coupon->type === \App\Enums\CouponType::Percentage)
                                    ٪{{ \App\Support\Persian::digits($coupon->value) }}
                                @else
                                    {{ \App\Support\Money::format($coupon->value) }}
                                @endif
                            </td>
                            <td class="num px-4 py-3 text-muted">
                                {{ $coupon->min_order_amount > 0 ? \App\Support\Money::format($coupon->min_order_amount) : '—' }}
                            </td>
                            <td class="num px-4 py-3 text-ink">
                                {{ \App\Support\Persian::digits($coupon->usages_count) }}
                                @if ($coupon->usage_limit)
                                    <span class="text-muted">/ {{ \App\Support\Persian::digits($coupon->usage_limit) }}</span>
                                @endif
                            </td>
                            <td class="num px-4 py-3 text-muted">
                                @if ($coupon->ends_at)
                                    {{ \App\Support\Persian::digits($coupon->ends_at->format('Y/m/d')) }}
                                @else
                                    بدون محدودیت
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] {{ $coupon->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                    {{ $coupon->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    @can('update', $coupon)
                                        {{-- Toggle by resubmitting the full row so no field is reset. --}}
                                        <form action="{{ route('admin.coupons.update', $coupon) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="code" value="{{ $coupon->code }}">
                                            <input type="hidden" name="type" value="{{ $coupon->type->value }}">
                                            <input type="hidden" name="value" value="{{ $coupon->value }}">
                                            <input type="hidden" name="min_order_amount" value="{{ $coupon->min_order_amount }}">
                                            <input type="hidden" name="max_discount_amount" value="{{ $coupon->max_discount_amount }}">
                                            <input type="hidden" name="usage_limit" value="{{ $coupon->usage_limit }}">
                                            <input type="hidden" name="per_user_limit" value="{{ $coupon->per_user_limit }}">
                                            <input type="hidden" name="starts_at" value="{{ $coupon->starts_at?->format('Y-m-d') }}">
                                            <input type="hidden" name="ends_at" value="{{ $coupon->ends_at?->format('Y-m-d') }}">
                                            <input type="hidden" name="is_active" value="{{ $coupon->is_active ? 0 : 1 }}">
                                            <button type="submit" class="text-muted hover:text-ink" title="تغییر وضعیت">
                                                <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $coupon)
                                        <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST"
                                              onsubmit="return confirm('این کد حذف شود؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-muted">کد تخفیفی ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @can('create', \App\Models\Coupon::class)
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">کد جدید</h2>

                <form action="{{ route('admin.coupons.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs text-muted">کد</label>
                        <input id="code" type="text" name="code" required dir="ltr" placeholder="WELCOME10"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm uppercase focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="type" class="block text-xs text-muted">نوع</label>
                        <select id="type" name="type" required
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="value" class="block text-xs text-muted">مقدار (درصد یا تومان)</label>
                        <input id="value" type="number" name="value" required min="1" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="min_order_amount" class="block text-xs text-muted">حداقل سفارش (تومان)</label>
                        <input id="min_order_amount" type="number" name="min_order_amount" min="0" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="usage_limit" class="block text-xs text-muted">سقف کل استفاده</label>
                        <input id="usage_limit" type="number" name="usage_limit" min="1" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="per_user_limit" class="block text-xs text-muted">سقف هر کاربر</label>
                        <input id="per_user_limit" type="number" name="per_user_limit" min="1" value="1" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="ends_at" class="block text-xs text-muted">تاریخ پایان</label>
                        <input id="ends_at" type="date" name="ends_at" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_active" value="1" checked
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        فعال
                    </label>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                        ایجاد
                    </button>
                </form>
            </aside>
        @endcan
    </div>

    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
