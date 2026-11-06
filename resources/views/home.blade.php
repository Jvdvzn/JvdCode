@extends('layouts.app')

@section('title', config('app.name').' | عینک طبی و آفتابی — انتخابی برای خاص‌پسندها')

@section('content')

    {{-- ============================================================
         Hero — scroll-assembled 3D eyewear
         ============================================================ --}}
    <section data-hero-scroll class="hero-scroll relative bg-ivory">
        <div data-hero-stage class="sticky top-0 flex min-h-[100svh] items-center overflow-hidden">
            <div class="container-shop w-full py-4 sm:py-6 lg:py-0">
                <div class="grid items-center gap-5 sm:gap-8 lg:grid-cols-[0.92fr_1.08fr] lg:gap-12">

                    {{-- Copy first in the DOM so it owns the right column in RTL. --}}
                    <div data-hero class="order-2 max-w-xl lg:order-none">
                        <p data-hero-line class="eyebrow">عینک طبی و آفتابی</p>

                        <h1 data-hero-line class="mt-3 text-[2rem] leading-[1.16] font-semibold tracking-tight text-ink sm:mt-4 sm:text-5xl md:text-[4rem] md:leading-[1.04]">
                            انتخابی خاص برای <span class="whitespace-nowrap">خاص‌پسندها</span>
                        </h1>

                        <p data-hero-line class="mt-4 max-w-md text-[0.9375rem] leading-relaxed text-ink-mute sm:mt-5 sm:text-lead">
                            مجموعه‌ای از جدیدترین فریم‌های طبی و عینک‌های آفتابی با طراحی منحصر‌به‌فرد، برای استایلی متفاوت و جذاب.
                        </p>

                        <div data-hero-line class="mt-5 flex flex-wrap items-center gap-3 sm:mt-9 sm:gap-4">
                            <a href="{{ route('catalog.index') }}"
                               class="inline-flex items-center gap-2 bg-ink px-5 py-3 text-[0.8125rem] font-medium text-ivory transition-opacity hover:opacity-90 sm:px-7 sm:py-3.5 sm:text-sm">
                                مشاهده محصولات
                                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                            </a>

                            <a href="{{ route('catalog.index', ['category' => 'sunglasses']) }}"
                               class="inline-flex items-center gap-2 border border-line-strong px-5 py-3 text-[0.8125rem] text-ink transition-colors hover:bg-paper sm:px-7 sm:py-3.5 sm:text-sm">
                                عینک آفتابی
                            </a>
                        </div>

                        <dl class="mt-10 hidden max-w-md grid-cols-3 gap-6 border-t border-line pt-6 sm:grid">
                            <div>
                                <dt class="text-[0.6875rem] tracking-wide text-muted">ارسال</dt>
                                <dd class="mt-1 text-sm text-ink">سراسر کشور</dd>
                            </div>
                            <div>
                                <dt class="text-[0.6875rem] tracking-wide text-muted">مشاوره</dt>
                                <dd class="mt-1 text-sm text-ink">انتخاب فریم</dd>
                            </div>
                            <div>
                                <dt class="text-[0.6875rem] tracking-wide text-muted">پرداخت</dt>
                                <dd class="mt-1 text-sm text-ink">آنلاین و امن</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- 3D stage. The canvas is painted by Three.js; the drawn
                         artwork underneath is the no-WebGL fallback. --}}
                    <div class="order-1 lg:order-none">
                        <div class="relative mx-auto w-full max-w-[26rem] sm:max-w-[32rem] lg:max-w-none">
                            <div data-hero-canvas-holder
                                 class="hero-canvas relative h-[24svh] min-h-[10rem] w-full sm:h-[38svh] lg:h-[64vh]">
                                <canvas data-hero-canvas class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>

                                <img
                                    src="{{ asset('images/banners/hero-editorial.svg') }}"
                                    alt="تصویرسازی فریم عینک روی زمینه کاغذی"
                                    class="absolute inset-0 h-full w-full object-contain"
                                    width="1200"
                                    height="1500"
                                    decoding="async"
                                >
                            </div>

                            <p data-hero-scroll-hint
                               class="mt-1 flex items-center justify-center gap-2 text-[0.6875rem] tracking-wide text-muted transition-opacity duration-300 lg:mt-3">
                                برای چیدن عینک، اسکرول کنید
                                <i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================
         Featured categories (C)
         ============================================================ --}}
    @if ($featuredCategories->isNotEmpty())
        <section class="border-t border-line py-16 md:py-20" aria-labelledby="categories-heading">
            <div class="container-shop">
                <x-section-heading
                    eyebrow="دسته‌بندی"
                    title="دسته‌بندی‌ها"
                    :link="route('catalog.index')"
                />

                <ul class="mt-10 grid grid-cols-2 gap-x-5 gap-y-8 md:grid-cols-3 lg:grid-cols-6">
                    @foreach ($featuredCategories as $category)
                        <li data-reveal>
                            <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" class="group block">
                                <div class="flex aspect-square items-center justify-center bg-surface transition-colors group-hover:bg-ivory-deep">
                                    <i data-lucide="glasses" class="h-10 w-10 text-line-strong transition-colors group-hover:text-bronze"></i>
                                </div>
                                <p class="mt-3 text-center text-sm font-medium text-ink">{{ $category->name }}</p>
                                <p class="num mt-0.5 text-center text-[0.6875rem] text-muted">
                                    {{ $category->products_count }} محصول
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============================================================
         Featured products (D)
         ============================================================ --}}
    @if ($featuredProducts->isNotEmpty())
        <section class="border-t border-line py-16 md:py-20" aria-labelledby="featured-heading">
            <div class="container-shop">
                <x-section-heading
                    eyebrow="ویترین"
                    title="انتخاب‌های ویژه"
                    :link="route('catalog.index')"
                />

                <div class="mt-10 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($featuredProducts as $index => $product)
                        <div data-reveal data-reveal-delay="{{ min($index * 0.05, 0.3) }}">
                            <x-product-card :product="$product" :priority="$index < 2" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================
         Editorial blocks (E)
         ============================================================ --}}
    @if ($editorialBanners->isNotEmpty())
        <section class="border-t border-line py-16 md:py-20" aria-label="مجموعه‌های ویژه">
            <div class="container-shop grid gap-6 md:grid-cols-2">
                @foreach ($editorialBanners->take(2) as $banner)
                    @php
                        $fallbackArt = $loop->first
                            ? 'images/banners/collection-optical.svg'
                            : 'images/banners/collection-sunglasses.svg';
                    @endphp

                    <a href="{{ $banner->link ?? route('catalog.index') }}"
                       data-reveal
                       class="group relative flex min-h-[22rem] flex-col justify-end overflow-hidden bg-ink p-8 text-ivory md:min-h-[26rem]">
                        <div class="absolute inset-0 transition-transform duration-700 group-hover:scale-[1.03]">
                            <img
                                src="{{ $banner->image ? asset('storage/'.$banner->image) : asset($fallbackArt) }}"
                                alt=""
                                class="h-full w-full object-cover"
                                loading="lazy"
                                width="1200"
                                height="800"
                            >
                        </div>

                        {{-- Scrim keeps the copy legible over either artwork. --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/55 to-ink/10"></div>

                        <div class="relative">
                            <p class="eyebrow text-bronze-soft">{{ $banner->subtitle ?? 'مجموعه' }}</p>
                            <h3 class="mt-3 text-headline font-semibold">{{ $banner->title }}</h3>
                            <span class="mt-5 inline-flex items-center gap-2 text-sm">
                                {{ $banner->cta_label ?? 'دیدن' }}
                                <i data-lucide="arrow-left" class="h-4 w-4 transition-transform duration-300 group-hover:-translate-x-1"></i>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================================================
         Trust (F) — only claims the shop itself makes
         ============================================================ --}}
    @php
        $trustItems = data_get($sections->get('trust')?->config, 'items', []);
    @endphp

    @if (! empty($trustItems))
        <section class="border-t border-line py-16 md:py-20" aria-label="خدمات فروشگاه">
            <div class="container-shop grid gap-8 md:grid-cols-3">
                @foreach ($trustItems as $item)
                    <div data-reveal class="flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center border border-line-strong text-bronze">
                            <i data-lucide="{{ $item['icon'] ?? 'check' }}" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-ink">{{ $item['title'] }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============================================================
         New arrivals
         ============================================================ --}}
    @if ($newArrivals->isNotEmpty())
        <section class="border-t border-line py-16 md:py-20" aria-labelledby="new-heading">
            <div class="container-shop">
                <x-section-heading
                    eyebrow="تازه‌ها"
                    title="جدیدترین‌ها"
                    :link="route('catalog.index', ['sort' => 'newest'])"
                />

                <div class="mt-10 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    @foreach ($newArrivals as $product)
                        <div data-reveal>
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================================
         Campaign banner — frame-fitting guidance
         ============================================================ --}}
    <section class="border-t border-line py-12 md:py-16" aria-labelledby="fitting-heading">
        <div class="container-shop">
            <div class="relative overflow-hidden bg-ivory">
                <img
                    src="{{ asset('images/banners/campaign-wide.svg') }}"
                    alt=""
                    class="absolute inset-0 h-full w-full object-cover"
                    loading="lazy"
                    width="2400"
                    height="900"
                >

                <div class="relative max-w-md px-6 py-14 md:px-12 md:py-20">
                    <p class="eyebrow">مشاوره</p>

                    <h2 id="fitting-heading" class="mt-3 text-title font-semibold text-ink md:text-headline">
                        انتخاب فریم، متناسب با صورت شما
                    </h2>

                    <p class="mt-4 text-sm leading-relaxed text-ink-mute">
                        اگر بین چند فریم مردد هستید، در انتخاب فرم و اندازه مناسب صورتتان راهنمایی می‌گیرید.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ route('catalog.index') }}"
                           class="inline-flex items-center gap-2 bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            دیدن مجموعه
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        </a>

                        <a href="{{ route('catalog.index', ['category' => 'sunglasses']) }}"
                           class="inline-flex items-center gap-2 border border-line-strong px-6 py-3 text-sm text-ink transition-colors hover:bg-paper">
                            عینک آفتابی
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================
         Instagram gallery (G)
         ============================================================ --}}
    @php
        $instagramUrl = $storeInstagram ?? 'https://www.instagram.com/ak._optic/';
    @endphp

    <section class="border-t border-line py-16 md:py-20" aria-labelledby="instagram-heading">
        <div class="container-shop">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">اینستاگرام</p>
                    <h2 id="instagram-heading" class="mt-2 text-title font-semibold text-ink md:text-headline">
                        ما را دنبال کنید
                    </h2>
                </div>

                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 text-sm text-ink link-underline hover:text-bronze hover:link-underline-active">
                    <x-instagram-mark />
                    <span dir="ltr">@ak._optic</span>
                </a>
            </div>

            @if ($instagramPosts->isNotEmpty())
                <ul class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
                    @foreach ($instagramPosts as $post)
                        <li>
                            <a href="{{ $post->url ?? $instagramUrl }}" target="_blank" rel="noopener noreferrer"
                               class="group block aspect-square overflow-hidden bg-surface">
                                <img
                                    src="{{ $post->image ? asset('storage/'.$post->image) : asset('images/placeholder-product.svg') }}"
                                    alt="{{ $post->caption ?? 'پست اینستاگرام' }}"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    loading="lazy"
                                >
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                {{-- No curated posts yet: link out rather than scraping a
                     profile we have no API access to. --}}
                <div class="mt-8 border border-line bg-paper px-6 py-10 text-center">
                    <p class="text-sm text-muted">
                        گالری اینستاگرام به‌زودی از سوی مدیر فروشگاه تکمیل می‌شود.
                    </p>
                    <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer"
                       class="mt-4 inline-flex items-center gap-2 text-sm text-bronze link-underline hover:link-underline-active">
                        مشاهده صفحه اینستاگرام
                        <i data-lucide="external-link" class="h-4 w-4"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- ============================================================
         FAQ (H)
         ============================================================ --}}
    @if ($faqs->isNotEmpty())
        <section class="border-t border-line py-16 md:py-20" aria-labelledby="faq-heading">
            <div class="container-reading">
                <p class="eyebrow text-center">پرسش‌های متداول</p>
                <h2 id="faq-heading" class="mt-2 text-center text-title font-semibold text-ink">سوالی دارید؟</h2>

                <div class="mt-10 divide-y divide-line border-y border-line">
                    @foreach ($faqs as $faq)
                        <div x-data="{ open: false }" class="py-4">
                            <button type="button" class="flex w-full items-center justify-between gap-4 text-start"
                                    @click="open = !open" :aria-expanded="open">
                                <span class="text-sm font-medium text-ink">{{ $faq->question }}</span>
                                <i data-lucide="plus" class="h-4 w-4 shrink-0 text-muted transition-transform" :class="open && 'rotate-45'"></i>
                            </button>
                            <p x-show="open" x-transition.opacity.duration.200ms class="mt-3 text-sm leading-relaxed text-muted">
                                {{ $faq->answer }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection
