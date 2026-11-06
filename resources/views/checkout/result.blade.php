@extends('layouts.app')

@section('title', 'نتیجه سفارش '.$order->number.' | '.config('app.name'))

@php
    $isPaid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
    $isCancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
    $payment = $payment ?? $order->latestPayment();
@endphp

@section('content')
    <div class="container-shop py-16">
        <div class="mx-auto max-w-2xl">

            {{-- Status banner --}}
            <div class="text-center">
                @if ($isPaid)
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-success-wash text-success">
                        <i data-lucide="check" class="h-8 w-8"></i>
                    </span>
                    <h1 class="mt-6 text-title font-semibold text-ink">پرداخت با موفقیت انجام شد</h1>
                    <p class="mt-2 text-sm text-muted">
                        سفارش شما ثبت شد. جزئیات از طریق ایمیل و پیامک ارسال می‌شود.
                    </p>
                @elseif ($isCancelled)
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-danger-wash text-danger">
                        <i data-lucide="x" class="h-8 w-8"></i>
                    </span>
                    <h1 class="mt-6 text-title font-semibold text-ink">سفارش لغو شد</h1>
                    <p class="mt-2 text-sm text-muted">
                        پرداخت انجام نشد. اگر مبلغی از حساب شما کسر شده باشد، تا ۷۲ ساعت بازگشت داده می‌شود.
                    </p>
                @else
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-warning-wash text-warning">
                        <i data-lucide="clock" class="h-8 w-8"></i>
                    </span>
                    <h1 class="mt-6 text-title font-semibold text-ink">در انتظار پرداخت</h1>
                    <p class="mt-2 text-sm text-muted">
                        سفارش شما ثبت شده اما پرداخت آن کامل نشده است.
                    </p>
                @endif
            </div>

            @if ($errors->any())
                <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Order summary --}}
            <div class="mt-10 border border-line bg-paper">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-6 py-4">
                    <div>
                        <p class="text-[0.6875rem] text-muted">شماره سفارش</p>
                        <p class="num mt-0.5 text-sm font-semibold text-ink">{{ $order->number }}</p>
                    </div>

                    <span class="px-2.5 py-1 text-xs font-medium
                        @class([
                            'bg-success-wash text-success' => $isPaid,
                            'bg-danger-wash text-danger' => $isCancelled,
                            'bg-warning-wash text-warning' => ! $isPaid && ! $isCancelled,
                        ])">
                        {{ $order->status->label() }}
                    </span>
                </div>

                <ul class="divide-y divide-line px-6">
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
                            </div>
                            <p class="num text-sm text-ink">{{ \App\Support\Money::format($item->line_total) }}</p>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-2 border-t border-line px-6 py-4 text-sm">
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

                @if ($payment?->ref_id)
                    <div class="border-t border-line px-6 py-4">
                        <p class="text-[0.6875rem] text-muted">کد پیگیری تراکنش</p>
                        <p class="num mt-0.5 text-sm text-ink">{{ $payment->ref_id }}</p>
                    </div>
                @endif
            </div>

            {{-- Actions --}}
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @if (! $isPaid && ! $isCancelled)
                    <form action="{{ route('payment.initiate', $order) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="bg-ink px-7 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            پرداخت سفارش
                        </button>
                    </form>
                @endif

                @auth
                    <a href="{{ route('account.orders.show', $order) }}"
                       class="border border-line-strong px-7 py-3 text-sm text-ink transition-colors hover:bg-surface">
                        جزئیات سفارش
                    </a>
                @endauth

                <a href="{{ route('catalog.index') }}"
                   class="px-7 py-3 text-sm text-muted transition-colors hover:text-ink">
                    ادامه خرید
                </a>
            </div>
        </div>
    </div>
@endsection
