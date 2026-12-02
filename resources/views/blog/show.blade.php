@extends('layouts.app')

@php
    $image = \App\Support\Media::url($article->featured_image);
    $shareUrl = route('blog.show', $article);
    $shareText = $article->title;
    $templateView = 'blog.templates.'.$article->template;
@endphp

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-8">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-ink">مجله</a></li>
                    @if ($article->category !== null)
                        <li aria-hidden="true">/</li>
                        <li><a href="{{ route('blog.category', $article->category) }}" class="hover:text-ink">{{ $article->category->name }}</a></li>
                    @endif
                    <li aria-hidden="true">/</li>
                    <li class="line-clamp-1 text-ink">{{ $article->title }}</li>
                </ol>
            </nav>
        </div>
    </div>

    @if ($preview)
        <div class="border-b border-bronze/40 bg-bronze-wash">
            <div class="container-shop flex flex-wrap items-center justify-between gap-3 py-3 text-xs text-ink">
                <span>پیش‌نمایش — این صفحه برای موتورهای جست‌وجو ایندکس نمی‌شود.</span>
                <a href="{{ route('admin.articles.edit', $article) }}" class="text-bronze hover:underline">بازگشت به ویرایش</a>
            </div>
        </div>
    @endif

    <div class="container-shop py-10 md:py-14">
        <div class="grid gap-12 lg:grid-cols-[1fr_18rem]">
            <article @if ($preview) data-preview @endif>
                <header class="max-w-3xl">
                    @if ($article->category !== null)
                        <a href="{{ route('blog.category', $article->category) }}" class="eyebrow text-bronze hover:underline">
                            {{ $article->category->name }}
                        </a>
                    @endif

                    <h1 class="mt-3 text-headline font-semibold leading-tight text-ink">{{ $article->title }}</h1>

                    @if (filled($article->excerpt))
                        <p class="mt-4 text-sm leading-8 text-muted">{{ $article->excerpt }}</p>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 border-y border-line py-3 text-[0.6875rem] text-muted">
                        @if ($article->author !== null)
                            <span class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center bg-ivory-deep text-[0.625rem] font-semibold text-ink">
                                    {{ $article->author->initials() }}
                                </span>
                                <span class="text-ink">{{ $article->author->name }}</span>
                            </span>
                        @endif
                        @if ($article->published_at !== null)
                            <span class="num">{{ \App\Support\Persian::digits($article->published_at->format('Y/m/d')) }}</span>
                        @endif
                        @if ($article->updated_at !== null && $article->published_at !== null && $article->updated_at->gt($article->published_at->copy()->addDay()))
                            <span class="num">آخرین به‌روزرسانی: {{ \App\Support\Persian::digits($article->updated_at->format('Y/m/d')) }}</span>
                        @endif
                        <span class="num">{{ \App\Support\Persian::digits($article->readingMinutes()) }} دقیقه مطالعه</span>
                        <span class="num">{{ \App\Support\Persian::digits($article->view_count) }} بازدید</span>
                    </div>
                </header>

                @if (view()->exists($templateView))
                    @include($templateView)
                @else
                    @include('blog.templates.standard')
                @endif

                @include('partials.faqs', [
                    'faqs' => $articleFaqs ?? collect(),
                    'faqContext' => 'article-'.$article->id,
                    'title' => 'پرسش‌های متداول این مقاله',
                ])

                @if (! empty($article->references))
                    <section class="mt-14 border-t border-line pt-10" aria-labelledby="references-heading">
                        <h2 id="references-heading" class="text-title font-semibold text-ink">منابع و مطالعه بیشتر</h2>
                        <ol class="mt-4 list-decimal space-y-2 ps-6 text-sm leading-7 text-ink-mute">
                            @foreach ((array) $article->references as $reference)
                                <li>
                                    @if (filled($reference['url'] ?? null))
                                        <a href="{{ $reference['url'] }}" target="_blank" rel="noopener noreferrer nofollow"
                                           class="text-bronze underline decoration-bronze/40 underline-offset-4 hover:decoration-bronze">
                                            {{ $reference['title'] ?? $reference['url'] }}
                                        </a>
                                    @else
                                        {{ $reference['title'] ?? '' }}
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($article->tags->isNotEmpty())
                    <div class="mt-12 flex flex-wrap items-center gap-2 border-t border-line pt-6">
                        <span class="text-[0.6875rem] text-muted">برچسب‌ها:</span>
                        @foreach ($article->tags as $tag)
                            <a href="{{ route('blog.tag', $tag) }}"
                               class="border border-line-strong px-2.5 py-1 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">
                                {{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Social sharing --}}
                <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-line pt-6">
                    <span class="text-[0.6875rem] text-muted">اشتراک‌گذاری:</span>

                    <a href="https://t.me/share/url?url={{ urlencode($shareUrl) }}&text={{ urlencode($shareText) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">تلگرام</a>

                    <a href="https://wa.me/?text={{ urlencode($shareText.' '.$shareUrl) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">واتساپ</a>

                    <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($shareText) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">X</a>

                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">لینکدین</a>

                    <button type="button"
                            onclick="navigator.clipboard.writeText('{{ $shareUrl }}').then(() => { this.textContent = 'کپی شد'; })"
                            class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">
                        کپی لینک
                    </button>
                </div>

                {{-- Author box --}}
                @if ($article->author !== null)
                    <div class="mt-10 flex items-start gap-4 border border-line bg-paper p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-ivory-deep text-sm font-semibold text-ink">
                            {{ $article->author->initials() }}
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ $article->author->name }}</p>
                            <p class="mt-1 text-[0.8125rem] leading-6 text-muted">
                                نویسنده در مجله {{ $storeName ?? config('app.name') }} — راهنمای انتخاب عینک و مراقبت از چشم.
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Previous / next --}}
                @if ($previous !== null || $next !== null)
                    <nav class="mt-10 grid gap-3 border-t border-line pt-6 sm:grid-cols-2" aria-label="مقاله‌های دیگر">
                        @if ($previous !== null)
                            <a href="{{ route('blog.show', $previous) }}" class="border border-line p-4 transition-colors hover:border-ink">
                                <span class="text-[0.625rem] text-muted">مقاله قبلی</span>
                                <span class="mt-1 block text-sm text-ink">{{ $previous->title }}</span>
                            </a>
                        @endif
                        @if ($next !== null)
                            <a href="{{ route('blog.show', $next) }}" class="border border-line p-4 text-end transition-colors hover:border-ink sm:col-start-2">
                                <span class="text-[0.625rem] text-muted">مقاله بعدی</span>
                                <span class="mt-1 block text-sm text-ink">{{ $next->title }}</span>
                            </a>
                        @endif
                    </nav>
                @endif
            </article>

            <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start" aria-label="ستون کنار مقاله">
                @if (($relatedProducts ?? collect())->isNotEmpty())
                    <div class="border border-line bg-paper p-5">
                        <h2 class="text-sm font-semibold text-ink">محصولات مرتبط</h2>
                        <ul class="mt-3 space-y-3">
                            @foreach ($relatedProducts as $product)
                                <li>
                                    <a href="{{ route('product.show', $product) }}" class="flex items-center gap-3 group">
                                        <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->name }}"
                                             loading="lazy" decoding="async"
                                             class="h-14 w-14 shrink-0 border border-line bg-surface object-cover">
                                        <span class="min-w-0">
                                            <span class="block truncate text-[0.8125rem] text-ink group-hover:text-bronze">{{ $product->name }}</span>
                                            <span class="num mt-0.5 block text-[0.625rem] text-muted">{{ \App\Support\Money::format((int) $product->price) }} تومان</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('catalog.index') }}" class="mt-3 block text-[0.625rem] text-bronze hover:underline">مشاهده همه محصولات</a>
                    </div>
                @endif

                @if ($related->isNotEmpty())
                    <div class="border border-line bg-paper p-5">
                        <h2 class="text-sm font-semibold text-ink">مقالات مرتبط</h2>
                        <ul class="mt-3 space-y-3">
                            @foreach ($related as $item)
                                <li>
                                    <a href="{{ route('blog.show', $item) }}" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                                        {{ $item->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @include('blog.partials.sidebar')
            </aside>
        </div>
    </div>
@endsection
