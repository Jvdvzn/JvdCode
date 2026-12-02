@extends('layouts.app')

@section('title', ($product->meta_title ?: $product->name).' | '.config('app.name'))
@section('meta_description', $product->meta_description ?: ($product->short_description ?: $product->name))
@section('og_image', $product->thumbnailUrl())

@php
    $variants = $product->activeVariants;
    $singleVariant = $variants->count() === 1 ? $variants->first() : null;
    $defaultVariant = $singleVariant;
    $basePrice = $product->priceFor($defaultVariant);
    $baseCompare = $product->compareAtPriceFor($defaultVariant);
    $baseStock = $singleVariant?->stock ?? (int) $product->stock;

    $variantPayload = $variants->map(fn ($variant) => [
        'id' => $variant->id,
        'name' => $variant->name,
        'price' => $product->priceFor($variant),
        'compare_at_price' => $product->compareAtPriceFor($variant),
        'stock' => max(0, (int) $variant->stock),
    ])->values()->all();

    $isWishlisted = auth()->check()
        && auth()->user()->wishlist()->first()?->items()->where('product_id', $product->id)->exists();
@endphp

@section('content')
    <div class="container-shop py-8">
        <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('catalog.index') }}" class="hover:text-ink">فروشگاه</a></li>
                @if ($product->category)
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover:text-ink">
                            {{ $product->category->name }}
                        </a>
                    </li>
                @endif
                <li aria-hidden="true">/</li>
                <li class="text-ink">{{ $product->name }}</li>
            </ol>
        </nav>
    </div>

    <div
        class="container-shop pb-16"
        x-data="productDetail(@js([
            'productId' => $product->id,
            'variants' => $variantPayload,
            'defaultVariantId' => $defaultVariant?->id,
            'basePrice' => $basePrice,
            'compareAtPrice' => $baseCompare,
            'baseStock' => $baseStock,
            'maxQuantity' => max(1, min(20, $baseStock)),
        ]))"
    >
        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">

            {{-- Gallery ------------------------------------------------------ --}}
            <div x-data="{ active: 0, zoom: false }" class="lg:sticky lg:top-28 lg:self-start">
                <div class="relative overflow-hidden bg-surface">
                    @forelse ($product->images as $index => $image)
                        <img
                            x-show="active === {{ $index }}"
                            src="{{ $image->url() }}"
                            alt="{{ $image->alt ?: $product->name }}"
                            width="800"
                            height="1000"
                            class="aspect-[4/5] w-full cursor-zoom-in object-cover transition-transform duration-500"
                            :class="zoom && 'scale-[1.6] cursor-zoom-out'"
                            @click="zoom = ! zoom"
                            @if ($index === 0) fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif
                        >
                    @empty
                        <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->name }}"
                             class="aspect-[4/5] w-full object-cover" width="800" height="1000" fetchpriority="high" decoding="sync">
                    @endforelse
                </div>

                @if ($product->images->count() > 1)
                    <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-5">
                        @foreach ($product->images as $index => $image)
                            <button type="button"
                                    class="overflow-hidden border transition-colors"
                                    :class="active === {{ $index }} ? 'border-ink' : 'border-transparent hover:border-line-strong'"
                                    @click="active = {{ $index }}; zoom = false"
                                    aria-label="تصویر {{ $index + 1 }}">
                                <img src="{{ $image->url() }}" alt="" class="aspect-square w-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Purchase ------------------------------------------------------ --}}
            <div>
                @if ($product->brand)
                    <p class="text-[0.6875rem] tracking-[0.16em] text-muted-light">{{ $product->brand->name }}</p>
                @endif

                <h1 class="mt-2 text-3xl font-semibold leading-tight text-ink sm:text-headline">{{ $product->name }}</h1>

                @if ($product->rating_count > 0)
                    <div class="mt-3 flex items-center gap-3">
                        <x-rating-stars :rating="$product->rating_avg" />
                        <span class="num text-xs text-muted">
                            {{ number_format((float) $product->rating_avg, 1) }} از ۵ ({{ $product->rating_count }} نظر)
                        </span>
                    </div>
                @endif

                @if ($product->short_description)
                    <p class="mt-4 text-sm leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                {{-- Price --}}
                <div class="mt-6 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="num text-3xl font-semibold text-ink" x-text="new Intl.NumberFormat('fa-IR').format(price)"></span>
                    <span class="text-sm text-muted">تومان</span>

                    <template x-if="discounted">
                        <span class="num text-sm text-muted-light line-through"
                              x-text="new Intl.NumberFormat('fa-IR').format(compareAtPrice)"></span>
                    </template>

                    <template x-if="discounted">
                        <span class="num bg-danger px-2 py-0.5 text-xs font-semibold text-white"
                              x-text="'٪' + discountPercent"></span>
                    </template>
                </div>

                {{-- Variants --}}
                @if ($variants->isNotEmpty())
                    <div class="mt-8">
                        <p class="text-xs font-semibold tracking-[0.16em] text-ink">رنگ / تنوع</p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($variants as $variant)
                                <button
                                    type="button"
                                    class="border px-4 py-2 text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                                    :class="variantId === {{ $variant->id }} ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-ink hover:border-ink'"
                                    @click="select({ id: {{ $variant->id }}, stock: {{ max(0, (int) $variant->stock) }} })"
                                    @disabled($variant->stock <= 0)
                                >
                                    {{ $variant->name }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Quantity + actions --}}
                <div class="mt-8 space-y-4">
                    <div class="flex items-center gap-4">
                        <div class="inline-flex items-center border border-line-strong">
                            <button type="button" @click="decrement()" class="inline-flex h-11 w-11 items-center justify-center text-ink disabled:opacity-30"
                                    :disabled="quantity <= 1" aria-label="کاهش تعداد">
                                <i data-lucide="minus" class="h-4 w-4"></i>
                            </button>
                            <span class="num w-9 text-center text-sm" x-text="quantity"></span>
                            <button type="button" @click="increment()" class="inline-flex h-11 w-11 items-center justify-center text-ink disabled:opacity-30"
                                    :disabled="quantity >= maxQuantity" aria-label="افزایش تعداد">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                            </button>
                        </div>

                        <p class="text-xs" :class="inStock ? 'text-success' : 'text-danger'">
                            <span x-show="inStock">موجود — <span class="num" x-text="stock"></span> عدد</span>
                            <span x-show="! inStock">ناموجود</span>
                        </p>
                    </div>

                    <p x-show="error" x-text="error" class="text-sm text-danger"></p>

                    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <form id="add-to-cart-form" action="{{ route('cart.add') }}" method="POST"
                              class="flex-1" @submit="add($event)">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="variant_id" :value="variantId">
                            <input type="hidden" name="quantity" :value="quantity">

                            <button
                                type="submit"
                                class="w-full bg-ink px-6 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90 disabled:opacity-40"
                                :disabled="! inStock || adding"
                            >
                                <span x-show="! adding">افزودن به سبد خرید</span>
                                <span x-show="adding" x-cloak>در حال افزودن…</span>
                            </button>
                        </form>

                        {{-- Buy now: add and jump straight to checkout. --}}
                        <form action="{{ route('cart.buy-now') }}" method="POST" class="flex-1 sm:min-w-0">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="variant_id" :value="variantId">
                            <input type="hidden" name="quantity" :value="quantity">

                            <button
                                type="submit"
                                class="w-full border border-line-strong px-6 py-3.5 text-sm text-ink transition-colors hover:bg-surface disabled:opacity-40"
                                :disabled="! inStock"
                            >
                                خرید سریع
                            </button>
                        </form>

                        @auth
                            <form action="{{ route('wishlist.toggle', $product) }}" method="POST" class="self-start">
                                @csrf
                                <button type="submit"
                                        class="inline-flex h-12 w-12 items-center justify-center border border-line-strong transition-colors hover:bg-surface"
                                        aria-label="افزودن به علاقه‌مندی‌ها">
                                    <i data-lucide="heart" class="h-5 w-5 {{ $isWishlisted ? 'fill-danger text-danger' : 'text-ink' }}"></i>
                                </button>
                            </form>
                        @endauth
                    </div>
                </div>

                {{-- Share --}}
                <div class="mt-6 flex items-center gap-3 border-t border-line pt-5">
                    <span class="text-xs text-muted">اشتراک‌گذاری</span>

                    <a href="https://t.me/share/url?url={{ urlencode($product->path()) }}&text={{ urlencode($product->name) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="text-muted transition-colors hover:text-ink" aria-label="اشتراک در تلگرام">
                        <i data-lucide="send" class="h-4 w-4"></i>
                    </a>

                    <a href="https://wa.me/?text={{ urlencode($product->name.' '.$product->path()) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="text-muted transition-colors hover:text-ink" aria-label="اشتراک در واتس‌اپ">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                    </a>

                    <button type="button"
                            class="text-muted transition-colors hover:text-ink"
                            x-data
                            @click="navigator.clipboard?.writeText('{{ $product->path() }}'); $dispatch('toast:push', { detail: { message: 'لینک کپی شد.', tone: 'success' } })"
                            aria-label="کپی لینک">
                        <i data-lucide="link" class="h-4 w-4"></i>
                    </button>
                </div>

                {{-- Specs --}}
                @php
                    $specs = array_filter([
                        'شکل فریم' => $product->frame_shape,
                        'جنس فریم' => $product->frame_material,
                        'نوع عدسی' => $product->lens_type,
                        'جنسیت' => $product->gender?->label(),
                        'کد کالا' => $product->sku,
                    ]);
                @endphp

                @if (! empty($specs))
                    <dl class="mt-8 divide-y divide-line border-y border-line text-sm">
                        @foreach ($specs as $label => $value)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="text-ink {{ $label === 'کد کالا' ? 'num' : '' }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>

        {{-- Description + reviews ------------------------------------------- --}}
        <div class="mt-20 grid gap-12 lg:grid-cols-[1fr_20rem]">
            <div>
                @if ($product->description)
                    <section aria-labelledby="description-heading">
                        <h2 id="description-heading" class="text-title font-semibold text-ink">توضیحات</h2>
                        <div class="mt-4 space-y-3 text-sm leading-7 text-ink-mute">
                            {!! nl2br(e($product->description)) !!}
                        </div>
                    </section>
                @endif

                <section class="mt-14" aria-labelledby="reviews-heading">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                        <h2 id="reviews-heading" class="text-title font-semibold text-ink">
                            نظرات
                            <span class="num text-sm font-normal text-muted">({{ $reviewSummary['count'] }})</span>
                        </h2>
                        <x-rating-stars :rating="$reviewSummary['average']" size="h-4 w-4" />
                    </div>

                    @if ($reviews->isEmpty())
                        <p class="mt-6 text-sm text-muted">هنوز نظری برای این محصول ثبت نشده است.</p>
                    @else
                        <ul class="mt-6 divide-y divide-line">
                            @foreach ($reviews as $review)
                                <li class="py-5">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-8 w-8 items-center justify-center bg-ivory-deep text-xs font-semibold text-ink">
                                                {{ $review->user?->initials() ?? 'ک' }}
                                            </span>
                                            <span class="text-sm text-ink">{{ $review->user?->name ?? 'کاربر' }}</span>
                                        </div>
                                        <x-rating-stars :rating="$review->rating" />
                                    </div>

                                    @if ($review->title)
                                        <p class="mt-3 text-sm font-medium text-ink">{{ $review->title }}</p>
                                    @endif

                                    @if ($review->body)
                                        <p class="mt-1.5 text-sm leading-6 text-muted">{{ $review->body }}</p>
                                    @endif

                                    @if ($review->admin_reply)
                                        <div class="mt-3 border-s-2 border-bronze/40 bg-surface px-4 py-3">
                                            <p class="text-[0.6875rem] font-semibold text-bronze">پاسخ فروشگاه</p>
                                            <p class="mt-1 text-sm leading-6 text-muted">{{ $review->admin_reply }}</p>
                                        </div>
                                    @endif

                                    <p class="num mt-3 text-[0.6875rem] text-muted-light">
                                        {{ \App\Support\Persian::digits($review->created_at->format('Y/m/d')) }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-6">{{ $reviews->links() }}</div>
                    @endif
                </section>
            </div>

            {{-- Rating summary --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="border border-line bg-paper p-6">
                    <p class="num text-4xl font-semibold text-ink">
                        {{ number_format($reviewSummary['average'], 1) }}
                    </p>
                    <x-rating-stars :rating="$reviewSummary['average']" class="mt-2" size="h-4 w-4" />

                    <ul class="mt-5 space-y-1.5">
                        @foreach ($reviewSummary['breakdown'] as $star => $count)
                            <li class="flex items-center gap-2 text-xs text-muted">
                                <span class="num w-3">{{ \App\Support\Persian::digits($star) }}</span>
                                <i data-lucide="star" class="h-3 w-3 text-bronze"></i>
                                <span class="h-1.5 flex-1 bg-ivory-deep">
                                    <span class="block h-full bg-bronze"
                                          style="width: {{ $reviewSummary['count'] > 0 ? round(($count / $reviewSummary['count']) * 100) : 0 }}%"></span>
                                </span>
                                <span class="num w-6 text-end">{{ \App\Support\Persian::digits($count) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @auth
                        @if ($canReview)
                            <details class="group mt-6 border border-line-strong">
                                <summary class="cursor-pointer px-4 py-2.5 text-center text-sm text-ink transition-colors hover:bg-surface">
                                    ثبت نظر
                                </summary>

                                <form action="{{ route('product.reviews.store', $product) }}" method="POST" class="space-y-3 border-t border-line p-4">
                                    @csrf

                                    @if ($errors->has('review'))
                                        <p class="text-xs text-danger">{{ $errors->first('review') }}</p>
                                    @endif

                                    <div>
                                        <label for="review-rating" class="block text-xs text-muted">امتیاز شما</label>
                                        <select id="review-rating" name="rating" required
                                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                            @for ($star = 5; $star >= 1; $star--)
                                                <option value="{{ $star }}" @selected(old('rating') == $star)>
                                                    {{ \App\Support\Persian::digits($star) }} از ۵
                                                </option>
                                            @endfor
                                        </select>
                                        @error('rating') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label for="review-title" class="block text-xs text-muted">عنوان (اختیاری)</label>
                                        <input id="review-title" type="text" name="title" maxlength="120" value="{{ old('title') }}"
                                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                        @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label for="review-body" class="block text-xs text-muted">متن نظر (اختیاری)</label>
                                        <textarea id="review-body" name="body" rows="4" maxlength="2000"
                                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">{{ old('body') }}</textarea>
                                        @error('body') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-colors hover:bg-bronze">
                                        ارسال نظر
                                    </button>

                                    <p class="text-[0.625rem] leading-5 text-muted-light">
                                        نظر شما پس از بررسی منتشر می‌شود.
                                    </p>
                                </form>
                            </details>
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                           class="mt-6 block border border-line-strong px-4 py-2.5 text-center text-sm text-ink transition-colors hover:bg-surface">
                            برای ثبت نظر وارد شوید
                        </a>
                    @endauth
                </div>
            </aside>
        </div>

        {{-- Related --------------------------------------------------------- --}}
        @if ($related->isNotEmpty())
            <section class="mt-20 border-t border-line pt-14" aria-labelledby="related-heading">
                <x-section-heading eyebrow="پیشنهاد" title="محصولات مرتبط" />
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Recently viewed -------------------------------------------------- --}}
        @if ($recentlyViewed->isNotEmpty())
            <section class="mt-16 border-t border-line pt-14" aria-labelledby="recent-heading">
                <h2 id="recent-heading" class="text-title font-semibold text-ink">بازدیدهای اخیر</h2>
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    @foreach ($recentlyViewed as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
