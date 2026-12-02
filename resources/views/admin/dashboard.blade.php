@extends('layouts.admin')

@section('title', 'داشبورد')
@section('heading', 'داشبورد')
@section('subheading', 'داده‌های ۳۰ روز گذشته')

@section('content')

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $cards = [
                [
                    'label' => 'درآمد',
                    'value' => \App\Support\Money::compact($revenue),
                    'unit' => 'تومان',
                    'change' => $revenueChange,
                    'icon' => 'banknote',
                ],
                [
                    'label' => 'سفارش‌های پرداخت‌شده',
                    'value' => \App\Support\Persian::digits(number_format($orderCount)),
                    'unit' => '',
                    'change' => $orderChange,
                    'icon' => 'package',
                ],
                [
                    'label' => 'میانگین سبد',
                    'value' => \App\Support\Money::compact($averageOrderValue),
                    'unit' => 'تومان',
                    'change' => $aovChange,
                    'icon' => 'trending-up',
                ],
                [
                    'label' => 'مشتریان',
                    'value' => \App\Support\Persian::digits(number_format($customerCount)),
                    'unit' => '',
                    'change' => null,
                    'note' => 'جدید: '.\App\Support\Persian::digits($newCustomers),
                    'icon' => 'users',
                ],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="border border-line bg-paper p-5">
                <div class="flex items-start justify-between">
                    <p class="text-xs text-muted">{{ $card['label'] }}</p>
                    <i data-lucide="{{ $card['icon'] }}" class="h-4 w-4 text-line-strong"></i>
                </div>

                <p class="num mt-3 text-2xl font-semibold text-ink">
                    {{ $card['value'] }}
                    @if ($card['unit'])
                        <span class="text-xs font-normal text-muted">{{ $card['unit'] }}</span>
                    @endif
                </p>

                @if ($card['change'] !== null)
                    <p class="mt-2 flex items-center gap-1 text-[0.6875rem]
                        {{ $card['change'] >= 0 ? 'text-success' : 'text-danger' }}">
                        <i data-lucide="{{ $card['change'] >= 0 ? 'arrow-up-right' : 'arrow-down-right' }}" class="h-3 w-3"></i>
                        <span class="num">{{ \App\Support\Persian::digits(number_format(abs($card['change']), 1)) }}٪</span>
                        <span class="text-muted">نسبت به دوره قبل</span>
                    </p>
                @elseif (! empty($card['note']))
                    <p class="mt-2 text-[0.6875rem] text-muted">{{ $card['note'] }}</p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Charts --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-[1.6fr_1fr]">
        {{-- `min-w-0` keeps the canvas from widening its grid column: a chart has
             an intrinsic pixel width and would otherwise push the card past the
             viewport on narrow screens. --}}
        <div class="min-w-0 border border-line bg-paper p-5">
            <div class="flex flex-wrap items-center justify-between gap-1">
                <h2 class="text-sm font-semibold text-ink">روند درآمد</h2>
                <span class="text-[0.6875rem] text-muted">۳۰ روز گذشته — تومان</span>
            </div>

            <div class="relative mt-4 h-64 w-full">
                <canvas id="revenueChart" aria-label="نمودار روند درآمد" role="img"></canvas>
            </div>
        </div>

        <div class="min-w-0 border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">وضعیت سفارش‌ها</h2>

            <ul class="mt-4 space-y-2">
                @foreach ($statusBreakdown as $value => $row)
                    <li class="flex items-center justify-between text-xs">
                        <span class="text-muted">{{ $row['label'] }}</span>
                        <span class="num text-ink">{{ \App\Support\Persian::digits($row['count']) }}</span>
                    </li>
                @endforeach
            </ul>

            @if ($unpaidOrders > 0)
                <p class="mt-4 border-t border-line pt-3 text-[0.6875rem] text-warning">
                    {{ \App\Support\Persian::digits($unpaidOrders) }} سفارش در انتظار پرداخت
                </p>
            @endif

            @if ($pendingReviews > 0)
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}"
                   class="mt-2 block text-[0.6875rem] text-bronze hover:underline">
                    {{ \App\Support\Persian::digits($pendingReviews) }} نظر در انتظار بررسی
                </a>
            @endif
        </div>
    </div>

    {{-- Tables --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        {{-- Recent orders --}}
        <div class="min-w-0 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">سفارش‌های اخیر</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-[0.6875rem] text-bronze hover:underline">همه</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-normal">شماره</th>
                            <th class="px-5 py-2.5 text-start font-normal">مبلغ</th>
                            <th class="px-5 py-2.5 text-start font-normal">وضعیت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentOrders as $order)
                            <tr class="hover:bg-surface">
                                <td class="px-5 py-2.5">
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="num text-ink hover:text-bronze">{{ $order->number }}</a>
                                </td>
                                <td class="num px-5 py-2.5 text-ink">{{ \App\Support\Money::format($order->grand_total) }}</td>
                                <td class="px-5 py-2.5">
                                    <span class="px-2 py-0.5 text-[0.625rem]
                                        @class([
                                            'bg-success-wash text-success' => in_array($order->status->value, ['paid', 'delivered'], true),
                                            'bg-danger-wash text-danger' => in_array($order->status->value, ['cancelled', 'refunded'], true),
                                            'bg-info-wash text-info' => in_array($order->status->value, ['processing', 'shipped'], true),
                                            'bg-warning-wash text-warning' => in_array($order->status->value, ['pending', 'on_hold'], true),
                                        ])">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-muted">سفارشی ثبت نشده است.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Top products --}}
        <div class="min-w-0 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">پرفروش‌ها</h2>
                <span class="text-[0.6875rem] text-muted">۹۰ روز</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-normal">محصول</th>
                            <th class="px-5 py-2.5 text-start font-normal">تعداد</th>
                            <th class="px-5 py-2.5 text-start font-normal">درآمد</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($topProducts as $row)
                            <tr class="hover:bg-surface">
                                <td class="px-5 py-2.5 text-ink">{{ $row['name'] }}</td>
                                <td class="num px-5 py-2.5 text-ink">{{ \App\Support\Persian::digits($row['units']) }}</td>
                                <td class="num px-5 py-2.5 text-ink">{{ \App\Support\Money::format($row['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-muted">داده‌ای موجود نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Low stock --}}
    @if ($lowStock->isNotEmpty())
        <div class="mt-4 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">موجودی کم</h2>
                <a href="{{ route('admin.inventory.index', ['low_only' => 1]) }}" class="text-[0.6875rem] text-bronze hover:underline">
                    مدیریت موجودی
                </a>
            </div>

            <ul class="divide-y divide-line">
                @foreach ($lowStock as $product)
                    <li class="flex items-center justify-between gap-4 px-5 py-2.5 text-xs">
                        <a href="{{ route('admin.products.edit', $product) }}" class="truncate text-ink hover:text-bronze">
                            {{ $product->name }}
                        </a>
                        <span class="num shrink-0 {{ $product->stock <= 0 ? 'text-danger' : 'text-warning' }}">
                            {{ \App\Support\Persian::digits($product->stock) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

@endsection

@push('scripts')
    <script>
        window.akChartData = @json($revenueTrend);
    </script>
    @vite('resources/js/admin-chart.js')
@endpush
