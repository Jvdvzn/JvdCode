@extends('layouts.account')

@section('title', 'سفارش‌های من | '.config('app.name'))

@section('account')
    <h1 class="text-title font-semibold text-ink">سفارش‌های من</h1>

    @if ($orders->isEmpty())
        <div class="mt-8 border border-line bg-paper py-16 text-center">
            <i data-lucide="package" class="mx-auto h-9 w-9 text-line-strong"></i>
            <p class="mt-4 text-sm text-muted">هنوز سفارشی ثبت نکرده‌اید.</p>
            <a href="{{ route('catalog.index') }}" class="mt-5 inline-block bg-ink px-6 py-2.5 text-sm text-ivory">
                شروع خرید
            </a>
        </div>
    @else
        <ul class="mt-8 space-y-3">
            @foreach ($orders as $order)
                <li class="border border-line bg-paper">
                    <a href="{{ route('account.orders.show', $order) }}"
                       class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-surface">
                        <div>
                            <p class="num text-sm font-medium text-ink">{{ $order->number }}</p>
                            <p class="num mt-0.5 text-[0.6875rem] text-muted">
                                {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}
                                — {{ \App\Support\Persian::digits($order->items_count) }} کالا
                            </p>
                        </div>

                        <div class="flex items-center gap-4">
                            <span class="px-2.5 py-1 text-xs
                                @class([
                                    'bg-success-wash text-success' => in_array($order->status->value, ['paid', 'delivered'], true),
                                    'bg-danger-wash text-danger' => in_array($order->status->value, ['cancelled', 'refunded'], true),
                                    'bg-info-wash text-info' => in_array($order->status->value, ['processing', 'shipped'], true),
                                    'bg-warning-wash text-warning' => in_array($order->status->value, ['pending', 'on_hold'], true),
                                ])">
                                {{ $order->status->label() }}
                            </span>

                            <span class="num text-sm text-ink">{{ \App\Support\Money::format($order->grand_total) }}</span>

                            <i data-lucide="chevron-left" class="h-4 w-4 text-muted"></i>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
@endsection
