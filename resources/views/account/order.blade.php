@extends('layouts.account')

@section('title', 'سفارش '.$order->number.' | '.config('app.name'))

@php
    $shipping = $order->addresses->firstWhere('type', 'shipping');
    $payment = $order->payments->sortByDesc('id')->first();
@endphp

@section('account')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('account.orders') }}" class="text-xs text-muted hover:text-ink">← بازگشت به سفارش‌ها</a>
            <h1 class="num mt-2 text-title font-semibold text-ink">{{ $order->number }}</h1>
            <p class="num mt-1 text-xs text-muted">
                ثبت‌شده در {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d H:i')) }}
            </p>
        </div>

        <a href="{{ route('payment.result', $order) }}"
           class="border border-line-strong px-5 py-2.5 text-sm text-ink transition-colors hover:bg-surface">
            وضعیت پرداخت
        </a>
    </div>

    {{-- Status timeline --}}
    <div class="mt-6 border border-line bg-paper p-5">
        <h2 class="text-sm font-semibold text-ink">وضعیت سفارش</h2>

        <ol class="mt-4 space-y-3">
            @foreach ($order->statusHistory->sortBy('created_at') as $history)
                <li class="flex gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-bronze"></span>
                    <div>
                        <p class="text-sm text-ink">
                            {{ $history->to_status ? (\App\Enums\OrderStatus::tryFrom($history->to_status)?->label() ?? $history->to_status) : '—' }}
                        </p>
                        <p class="num mt-0.5 text-[0.6875rem] text-muted">
                            {{ \App\Support\Persian::digits($history->created_at->format('Y/m/d H:i')) }}
                        </p>
                        @if ($history->note)
                            <p class="mt-1 text-xs text-muted">{{ $history->note }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Items --}}
    <div class="mt-6 border border-line bg-paper">
        <h2 class="border-b border-line px-5 py-4 text-sm font-semibold text-ink">کالاها</h2>

        <ul class="divide-y divide-line px-5">
            @foreach ($order->items as $item)
                <li class="flex items-center gap-4 py-4">
                    <img src="{{ $item->image ? asset('storage/'.$item->image) : asset('images/placeholder-product.svg') }}"
                         alt="" class="h-16 w-14 shrink-0 bg-surface object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm text-ink">{{ $item->product_name }}</p>
                        @if ($item->variant_name)
                            <p class="mt-0.5 text-xs text-muted">{{ $item->variant_name }}</p>
                        @endif
                        <p class="num mt-1 text-xs text-muted">
                            {{ \App\Support\Persian::digits($item->quantity) }} ×
                            {{ \App\Support\Money::format($item->unit_price) }}
                        </p>
                        @if ($item->hasConfiguration())
                            <div class="mt-2">
                                <x-order-item-configuration :configuration="(array) $item->configuration" />
                            </div>
                        @endif
                    </div>
                    <p class="num text-sm text-ink">{{ \App\Support\Money::format($item->line_total) }}</p>
                </li>
            @endforeach
        </ul>

        <dl class="space-y-2 border-t border-line px-5 py-4 text-sm">
            <div class="flex justify-between">
                <dt class="text-muted">جمع کالاها</dt>
                <dd class="num text-ink">{{ \App\Support\Money::format($order->subtotal) }}</dd>
            </div>
            @if ($order->discount_total > 0)
                <div class="flex justify-between">
                    <dt class="text-muted">تخفیف</dt>
                    <dd class="num text-success">− {{ \App\Support\Money::format($order->discount_total) }}</dd>
                </div>
            @endif
            <div class="flex justify-between">
                <dt class="text-muted">ارسال</dt>
                <dd class="num text-ink">
                    {{ $order->shipping_total > 0 ? \App\Support\Money::format($order->shipping_total) : 'رایگان' }}
                </dd>
            </div>
            <div class="flex justify-between border-t border-line pt-2.5">
                <dt class="font-medium text-ink">مبلغ کل</dt>
                <dd class="num font-semibold text-ink">{{ \App\Support\Money::withUnit($order->grand_total) }}</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        {{-- Shipping --}}
        @if ($shipping)
            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">آدرس تحویل</h2>
                <p class="mt-3 text-xs leading-6 text-ink-mute">{{ $shipping->first_name }} {{ $shipping->last_name }}</p>
                <p class="mt-1 text-xs leading-6 text-ink-mute">{{ $shipping->formatted() }}</p>
                <p class="num mt-2 text-xs text-muted">{{ $shipping->phone }}</p>
            </div>
        @endif

        {{-- Payment --}}
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">پرداخت</h2>

            @if ($payment)
                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">وضعیت</dt>
                        <dd class="text-ink">{{ $payment->status->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">روش</dt>
                        <dd class="text-ink">{{ $payment->provider }}</dd>
                    </div>
                    @if ($payment->ref_id)
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">کد پیگیری</dt>
                            <dd class="num text-ink">{{ $payment->ref_id }}</dd>
                        </div>
                    @endif
                </dl>
            @else
                <p class="mt-3 text-xs text-muted">تراکنشی ثبت نشده است.</p>
            @endif
        </div>
    </div>

    @if ($order->customer_note)
        <div class="mt-6 border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">یادداشت شما</h2>
            <p class="mt-2 text-xs leading-6 text-muted">{{ $order->customer_note }}</p>
        </div>
    @endif
@endsection
