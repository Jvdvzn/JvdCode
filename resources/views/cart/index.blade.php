@extends('layouts.app')

@section('title', 'سبد خرید | '.config('app.name'))

@section('content')
    <div class="container-shop py-12">
        <h1 class="text-headline font-semibold text-ink">سبد خرید</h1>

        @if ($items->isEmpty())
            <div class="mt-16 border border-line bg-paper py-20 text-center">
                <i data-lucide="shopping-bag" class="mx-auto h-10 w-10 text-line-strong"></i>
                <p class="mt-4 text-sm text-muted">سبد خرید شما خالی است.</p>
                <a href="{{ route('catalog.index') }}"
                   class="mt-6 inline-block bg-ink px-7 py-3 text-sm text-ivory transition-opacity hover:opacity-90">
                    مشاهده محصولات
                </a>
            </div>
        @else
            <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_22rem]">
                {{-- Lines --}}
                <div>
                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($items as $item)
                            @php
                                $product = $item->product;
                                $variant = $item->variant;
                                $unitPrice = $product?->priceFor($variant) ?? 0;
                                $available = $product ? app(\App\Services\InventoryService::class)->availableFor($product, $variant) : 0;
                            @endphp

                            <li class="flex gap-4 py-5">
                                <a href="{{ $product?->path() ?? '#' }}" class="shrink-0">
                                    <img src="{{ $product?->thumbnailUrl() ?? asset('images/placeholder-product.svg') }}"
                                         alt="{{ $product?->name }}"
                                         class="h-24 w-20 shrink-0 bg-surface object-cover sm:h-28 sm:w-24" loading="lazy">
                                </a>

                                <div class="flex min-w-0 flex-1 flex-col justify-between">
                                    <div>
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="min-w-0">
                                                <a href="{{ $product?->path() ?? '#' }}"
                                                   class="block text-sm font-medium text-ink hover:text-bronze">
                                                    {{ $product?->name ?? 'محصول حذف‌شده' }}
                                                </a>
                                                @if ($variant)
                                                    <p class="mt-1 text-xs text-muted">{{ $variant->name }}</p>
                                                @endif
                                            </div>

                                            <form action="{{ route('cart.remove', $item) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="-m-2 inline-flex h-10 w-10 items-center justify-center text-muted transition-colors hover:text-danger" aria-label="حذف">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        </div>

                                        @if ($available <= 0)
                                            <p class="mt-2 text-xs text-danger">این کالا در حال حاضر ناموجود است.</p>
                                        @elseif ($available < $item->quantity)
                                            <p class="mt-2 text-xs text-warning">فقط {{ $available }} عدد موجود است.</p>
                                        @endif
                                    </div>

                                    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                                        <form action="{{ route('cart.update', $item) }}" method="POST" class="flex items-center">
                                            @csrf
                                            @method('PATCH')

                                            <div class="inline-flex items-center border border-line-strong">
                                                <button type="submit" name="quantity" value="{{ max(0, $item->quantity - 1) }}"
                                                        class="inline-flex h-10 w-10 items-center justify-center text-ink" aria-label="کاهش">
                                                    <i data-lucide="minus" class="h-3.5 w-3.5"></i>
                                                </button>
                                                <span class="num w-9 text-center text-sm">{{ \App\Support\Persian::digits($item->quantity) }}</span>
                                                <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}"
                                                        class="inline-flex h-10 w-10 items-center justify-center text-ink" aria-label="افزایش">
                                                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                                </button>
                                            </div>
                                        </form>

                                        <p class="num text-sm font-semibold text-ink">
                                            {{ \App\Support\Money::format($unitPrice * $item->quantity) }}
                                            <span class="text-xs font-normal text-muted">تومان</span>
                                        </p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <a href="{{ route('catalog.index') }}" class="text-sm text-ink link-underline hover:link-underline-active">
                            ادامه خرید
                        </a>

                        <form action="{{ route('cart.clear') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-muted transition-colors hover:text-danger">
                                خالی کردن سبد
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Summary --}}
                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="border border-line bg-paper p-6">
                        <h2 class="text-sm font-semibold tracking-wide text-ink">خلاصه سفارش</h2>

                        {{-- Coupon --}}
                        <div class="mt-5">
                            @if ($couponCode)
                                <div class="flex items-center justify-between border border-success/30 bg-success-wash px-3 py-2">
                                    <span class="num text-xs text-success">{{ $couponCode }}</span>
                                    <form action="{{ route('cart.coupon.remove') }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-success/70 hover:text-success">حذف</button>
                                    </form>
                                </div>
                            @else
                                <form action="{{ route('cart.coupon') }}" method="POST" class="flex">
                                    @csrf
                                    <label for="coupon" class="sr-only">کد تخفیف</label>
                                    <input id="coupon" type="text" name="code" dir="ltr" placeholder="کد تخفیف"
                                           class="min-w-0 flex-1 border border-line-strong bg-paper px-3 py-2 text-xs uppercase placeholder:normal-case focus:border-ink focus:outline-none">
                                    <button type="submit" class="shrink-0 bg-ink px-3 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                                        اعمال
                                    </button>
                                </form>
                            @endif

                            @if ($couponError)
                                <p class="mt-2 text-xs text-danger">{{ $couponError }}</p>
                            @endif
                        </div>

                        <dl class="mt-5 space-y-2.5 border-t border-line pt-5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">جمع کالاها</dt>
                                <dd class="num text-ink">{{ \App\Support\Money::format($subtotal) }}</dd>
                            </div>

                            @if ($discount > 0)
                                <div class="flex justify-between">
                                    <dt class="text-muted">تخفیف</dt>
                                    <dd class="num text-success">− {{ \App\Support\Money::format($discount) }}</dd>
                                </div>
                            @endif

                            <div class="flex justify-between border-t border-line pt-2.5">
                                <dt class="font-medium text-ink">مبلغ قابل پرداخت</dt>
                                <dd class="num font-semibold text-ink">
                                    {{ \App\Support\Money::format(max(0, $subtotal - $discount)) }}
                                    <span class="text-xs font-normal text-muted">تومان</span>
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-[0.6875rem] leading-relaxed text-muted-light">
                            هزینه ارسال در مرحله پرداخت و بر اساس روش انتخابی محاسبه می‌شود.
                            @if ($freeThreshold > 0)
                                ارسال برای سفارش‌های بالای {{ \App\Support\Money::withUnit($freeThreshold) }} رایگان است.
                            @endif
                        </p>

                        <a href="{{ route('checkout.show') }}"
                           class="mt-5 block bg-ink px-6 py-3.5 text-center text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ادامه و پرداخت
                        </a>
                    </div>
                </aside>
            </div>
        @endif

        {{-- Suggestions --}}
        @if ($suggestions->isNotEmpty())
            <section class="mt-20 border-t border-line pt-14">
                <x-section-heading eyebrow="پیشنهاد" title="شاید بپسندید" />
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    @foreach ($suggestions as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
