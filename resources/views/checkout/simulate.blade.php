@extends('layouts.app')

@section('title', 'درگاه آزمایشی')

{{--
    Development-only stand-in for the bank page. It exists so the real
    initiate → callback → verify → settle path can be exercised locally
    without a Zarinpal merchant account and without touching production code.
--}}
@section('content')
    <div class="container-shop py-20">
        <div class="mx-auto max-w-lg border border-line bg-paper">
            <div class="border-b border-line bg-warning-wash px-6 py-3">
                <p class="text-xs font-semibold text-warning">درگاه آزمایشی — فقط محیط توسعه</p>
            </div>

            <div class="px-6 py-8">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">سفارش</dt>
                        <dd class="num text-ink">{{ $order->number }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">مبلغ</dt>
                        <dd class="num font-semibold text-ink">{{ \App\Support\Money::withUnit($payment->amount) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">شناسه تراکنش</dt>
                        <dd class="num text-xs text-ink-mute">{{ $payment->authority }}</dd>
                    </div>
                </dl>

                <div class="mt-8 grid gap-3 sm:grid-cols-2">
                    <a href="{{ $approveUrl }}"
                       class="bg-ink px-6 py-3 text-center text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                        پرداخت موفق
                    </a>

                    <a href="{{ $cancelUrl }}"
                       class="border border-line-strong px-6 py-3 text-center text-sm text-ink transition-colors hover:bg-surface">
                        انصراف
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
