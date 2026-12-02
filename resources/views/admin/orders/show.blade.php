@extends('layouts.admin')

@section('title', 'سفارش '.$order->number)
@section('heading', 'سفارش '.$order->number)
@section('subheading', \App\Support\Persian::digits($order->created_at->format('Y/m/d H:i')))

@section('actions')
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
       class="border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
        فاکتور
    </a>
@endsection

@php
    $shipping = $order->addresses->firstWhere('type', 'shipping');
@endphp

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">

        <div class="space-y-4">
            {{-- Items --}}
            <section class="border border-line bg-paper">
                <h2 class="border-b border-line px-5 py-4 text-sm font-semibold text-ink">اقلام سفارش</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="border-b border-line text-muted">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-normal">کالا</th>
                                <th class="px-5 py-2.5 text-start font-normal">SKU</th>
                                <th class="px-5 py-2.5 text-start font-normal">قیمت واحد</th>
                                <th class="px-5 py-2.5 text-start font-normal">تعداد</th>
                                <th class="px-5 py-2.5 text-start font-normal">جمع</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="text-ink">{{ $item->product_name }}</p>
                                        @if ($item->variant_name)
                                            <p class="mt-0.5 text-[0.625rem] text-muted">{{ $item->variant_name }}</p>
                                        @endif
                                        @if ($item->hasConfiguration())
                                            <div class="mt-2">
                                                <x-order-item-configuration :configuration="(array) $item->configuration" />
                                            </div>
                                        @endif
                                    </td>
                                    <td class="num px-5 py-3 text-muted">{{ $item->sku }}</td>
                                    <td class="num px-5 py-3 text-ink">{{ \App\Support\Money::format($item->unit_price) }}</td>
                                    <td class="num px-5 py-3 text-ink">{{ \App\Support\Persian::digits($item->quantity) }}</td>
                                    <td class="num px-5 py-3 text-ink">{{ \App\Support\Money::format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <dl class="space-y-2 border-t border-line px-5 py-4 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-muted">جمع کالاها</dt>
                        <dd class="num text-ink">{{ \App\Support\Money::format($order->subtotal) }}</dd>
                    </div>
                    @if ($order->discount_total > 0)
                        <div class="flex justify-between">
                            <dt class="text-muted">
                                تخفیف
                                @if ($order->coupon_code)
                                    <span class="num text-bronze">({{ $order->coupon_code }})</span>
                                @endif
                            </dt>
                            <dd class="num text-success">− {{ \App\Support\Money::format($order->discount_total) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-muted">ارسال</dt>
                        <dd class="num text-ink">
                            {{ $order->shipping_total > 0 ? \App\Support\Money::format($order->shipping_total) : 'رایگان' }}
                        </dd>
                    </div>
                    <div class="flex justify-between border-t border-line pt-2.5 text-sm">
                        <dt class="font-medium text-ink">مبلغ کل</dt>
                        <dd class="num font-semibold text-ink">{{ \App\Support\Money::withUnit($order->grand_total) }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Status change --}}
            @can('update', $order)
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">تغییر وضعیت</h2>

                    @if (empty($targets))
                        <p class="mt-3 text-xs text-muted">این سفارش در وضعیت نهایی است و تغییر نمی‌کند.</p>
                    @else
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="status" class="block text-xs text-muted">وضعیت جدید</label>
                                <select id="status" name="status" required
                                        class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                    @foreach ($targets as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="note" class="block text-xs text-muted">یادداشت (اختیاری)</label>
                                <input id="note" type="text" name="note"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            </div>

                            <button type="submit" class="self-end bg-ink px-5 py-2 text-sm text-ivory transition-opacity hover:opacity-90">
                                اعمال
                            </button>
                        </form>
                    @endif

                    {{-- Internal note --}}
                    <form action="{{ route('admin.orders.notes', $order) }}" method="POST" class="mt-5 border-t border-line pt-4">
                        @csrf
                        @method('PATCH')

                        <label for="internal_note" class="block text-xs text-muted">یادداشت داخلی</label>
                        <textarea id="internal_note" name="internal_note" rows="2"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">{{ $order->internal_note }}</textarea>

                        <button type="submit" class="mt-3 border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
                            ذخیره یادداشت
                        </button>
                    </form>
                </section>
            @endcan

            {{-- History --}}
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">تاریخچه</h2>

                <ol class="mt-4 space-y-3">
                    @forelse ($order->statusHistory->sortByDesc('created_at') as $history)
                        <li class="flex gap-3 text-xs">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-bronze"></span>
                            <div>
                                <p class="text-ink">
                                    {{ \App\Enums\OrderStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}
                                    @if ($history->user)
                                        <span class="text-muted">— {{ $history->user->name }}</span>
                                    @endif
                                </p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted">
                                    {{ \App\Support\Persian::digits($history->created_at->format('Y/m/d H:i')) }}
                                </p>
                                @if ($history->note)
                                    <p class="mt-1 text-muted">{{ $history->note }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-xs text-muted">تاریخچه‌ای ثبت نشده است.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">وضعیت</h2>

                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">سفارش</dt>
                        <dd class="text-ink">{{ $order->status->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">پرداخت</dt>
                        <dd class="text-ink">{{ $order->payment_status->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">ارسال</dt>
                        <dd class="text-ink">{{ $order->shipping_method ?? '—' }}</dd>
                    </div>
                </dl>

                @if ($order->tracking_number)
                    <p class="mt-3 border-t border-line pt-3 text-xs">
                        <span class="text-muted">کد رهگیری: </span>
                        <span class="num text-ink">{{ $order->tracking_number }}</span>
                    </p>
                @endif
            </section>

            @if ($shipping)
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">تحویل‌گیرنده</h2>

                    <p class="mt-3 text-xs text-ink">{{ $shipping->first_name }} {{ $shipping->last_name }}</p>
                    <p class="num mt-1 text-xs text-muted">{{ $shipping->phone }}</p>
                    <p class="mt-2 text-xs leading-6 text-ink-mute">{{ $shipping->formatted() }}</p>
                    @if ($shipping->postal_code)
                        <p class="num mt-1 text-xs text-muted">کد پستی: {{ $shipping->postal_code }}</p>
                    @endif
                </section>
            @endif

            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">مشتری</h2>

                <p class="mt-3 text-xs text-ink">{{ $order->user?->name ?? 'خرید مهمان' }}</p>
                <p class="num mt-1 text-xs text-muted">{{ $order->email }}</p>
                <p class="num mt-1 text-xs text-muted">{{ $order->phone }}</p>

                @if ($order->user)
                    <a href="{{ route('admin.customers.show', $order->user) }}"
                       class="mt-3 block text-xs text-bronze hover:underline">پروفایل مشتری</a>
                @endif
            </section>

            {{-- Payments --}}
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">تراکنش‌ها</h2>

                <ul class="mt-3 space-y-2">
                    @forelse ($order->payments->sortByDesc('id') as $payment)
                        <li class="border-b border-line pb-2 text-xs last:border-0 last:pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-ink">{{ $payment->provider }}</span>
                                <span class="px-1.5 py-0.5 text-[0.625rem]
                                    @class([
                                        'bg-success-wash text-success' => $payment->status === \App\Enums\PaymentStatus::Paid,
                                        'bg-danger-wash text-danger' => in_array($payment->status, [\App\Enums\PaymentStatus::Failed, \App\Enums\PaymentStatus::Cancelled], true),
                                        'bg-warning-wash text-warning' => $payment->status === \App\Enums\PaymentStatus::Pending,
                                        'bg-ivory-deep text-muted' => $payment->status === \App\Enums\PaymentStatus::Unpaid,
                                    ])">
                                    {{ $payment->status->label() }}
                                </span>
                            </div>
                            <p class="num mt-1 text-muted">{{ \App\Support\Money::format($payment->amount) }}</p>
                            @if ($payment->ref_id)
                                <p class="num mt-0.5 text-[0.625rem] text-muted">کد: {{ $payment->ref_id }}</p>
                            @endif
                            @if ($payment->failure_reason)
                                <p class="mt-1 text-[0.625rem] text-danger">{{ $payment->failure_reason }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs text-muted">تراکنشی ثبت نشده است.</li>
                    @endforelse
                </ul>
            </section>

            @if ($order->customer_note)
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">یادداشت مشتری</h2>
                    <p class="mt-2 text-xs leading-6 text-muted">{{ $order->customer_note }}</p>
                </section>
            @endif
        </aside>
    </div>
@endsection
