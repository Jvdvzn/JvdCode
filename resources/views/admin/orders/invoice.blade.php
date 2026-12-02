<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>فاکتور {{ $order->number }}</title>

    {{--
        Print invoice. It renders from the stored order snapshot, so a reprint
        always matches what the customer actually bought even if the catalogue
        price changed since.
    --}}
    @vite(['resources/css/app.css'])

    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            @page { size: A4; margin: 14mm; }
        }
    </style>
</head>
<body class="bg-surface text-ink antialiased">

<div class="mx-auto max-w-3xl bg-paper p-10">

    <div class="no-print mb-6 flex items-center justify-between">
        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs text-muted hover:text-ink">← بازگشت به سفارش</a>
        <button type="button" onclick="window.print()" class="bg-ink px-4 py-2 text-xs text-ivory">چاپ</button>
    </div>

    {{-- Header --}}
    <header class="flex items-start justify-between border-b border-line pb-6">
        <div>
            <p class="wordmark text-xl text-ink">AK Optic</p>
            <p class="mt-1 text-xs text-muted">عینک طبی و آفتابی</p>
        </div>

        <div class="text-end">
            <p class="text-xs text-muted">فاکتور فروش</p>
            <p class="num mt-1 text-sm font-semibold text-ink">{{ $order->number }}</p>
            <p class="num mt-1 text-xs text-muted">
                {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}
            </p>
        </div>
    </header>

    {{-- Parties --}}
    <div class="mt-6 grid gap-6 text-xs sm:grid-cols-2">
        <div>
            <p class="font-semibold text-ink">خریدار</p>
            @php $shipping = $order->addresses->firstWhere('type', 'shipping'); @endphp

            @if ($shipping)
                <p class="mt-2 text-ink-mute">{{ $shipping->first_name }} {{ $shipping->last_name }}</p>
                <p class="num mt-1 text-muted">{{ $shipping->phone }}</p>
                <p class="mt-1 leading-6 text-ink-mute">{{ $shipping->formatted() }}</p>
                @if ($shipping->postal_code)
                    <p class="num mt-1 text-muted">کد پستی: {{ $shipping->postal_code }}</p>
                @endif
            @else
                <p class="mt-2 text-muted">{{ $order->email }}</p>
            @endif
        </div>

        <div>
            <p class="font-semibold text-ink">وضعیت</p>
            <p class="mt-2 text-ink-mute">سفارش: {{ $order->status->label() }}</p>
            <p class="mt-1 text-ink-mute">پرداخت: {{ $order->payment_status->label() }}</p>
            @if ($order->paid_at)
                <p class="num mt-1 text-muted">
                    تاریخ پرداخت: {{ \App\Support\Persian::digits($order->paid_at->format('Y/m/d H:i')) }}
                </p>
            @endif
        </div>
    </div>

    {{-- Items --}}
    <table class="mt-8 w-full text-xs">
        <thead class="border-y border-line text-muted">
            <tr>
                <th class="py-2 text-start font-normal">#</th>
                <th class="py-2 text-start font-normal">کالا</th>
                <th class="py-2 text-start font-normal">SKU</th>
                <th class="py-2 text-start font-normal">قیمت واحد</th>
                <th class="py-2 text-start font-normal">تعداد</th>
                <th class="py-2 text-start font-normal">جمع</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($order->items as $index => $item)
                <tr>
                    <td class="num py-2 text-muted">{{ \App\Support\Persian::digits($index + 1) }}</td>
                    <td class="py-2">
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
                    <td class="num py-2 text-muted">{{ $item->sku }}</td>
                    <td class="num py-2 text-ink">{{ \App\Support\Money::format($item->unit_price) }}</td>
                    <td class="num py-2 text-ink">{{ \App\Support\Persian::digits($item->quantity) }}</td>
                    <td class="num py-2 text-ink">{{ \App\Support\Money::format($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totals --}}
    <div class="mt-6 ms-auto w-full max-w-xs">
        <dl class="space-y-2 text-xs">
            <div class="flex justify-between">
                <dt class="text-muted">جمع کالاها</dt>
                <dd class="num text-ink">{{ \App\Support\Money::format($order->subtotal) }}</dd>
            </div>
            @if ($order->discount_total > 0)
                <div class="flex justify-between">
                    <dt class="text-muted">تخفیف</dt>
                    <dd class="num text-ink">− {{ \App\Support\Money::format($order->discount_total) }}</dd>
                </div>
            @endif
            <div class="flex justify-between">
                <dt class="text-muted">ارسال</dt>
                <dd class="num text-ink">
                    {{ $order->shipping_total > 0 ? \App\Support\Money::format($order->shipping_total) : 'رایگان' }}
                </dd>
            </div>
            <div class="flex justify-between border-t border-line pt-2 text-sm">
                <dt class="font-semibold text-ink">مبلغ نهایی</dt>
                <dd class="num font-semibold text-ink">{{ \App\Support\Money::withUnit($order->grand_total) }}</dd>
            </div>
        </dl>
    </div>

    <footer class="mt-10 border-t border-line pt-4 text-[0.625rem] leading-5 text-muted">
        این فاکتور از سامانه {{ config('app.name') }} صادر شده است.
    </footer>
</div>

</body>
</html>
