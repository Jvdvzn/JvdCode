@php
    $footerCategories = \App\Models\Category::query()->active()->roots()->orderBy('position')->limit(5)->get();
    $footerPages = \App\Models\Page::query()->published()->orderBy('title')->get();
@endphp

<footer class="mt-24 border-t border-line bg-ivory-deep/40">
    <div class="container-shop py-16">
        <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-4">

            {{-- Identity --}}
            <div class="lg:col-span-1">
                <p class="wordmark text-xl text-ink">AK Optic</p>
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    {{ $storeTagline ?? 'عینک طبی و آفتابی' }}
                </p>

                @if (! empty($storeAddress))
                    <p class="mt-4 flex items-start gap-2 text-sm leading-relaxed text-muted">
                        <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-bronze"></i>
                        <span>{{ $storeAddress }}</span>
                    </p>
                @endif

                @if (! empty($storePhone))
                    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
                        <i data-lucide="phone" class="h-4 w-4 shrink-0 text-bronze"></i>
                        <a href="tel:{{ $storePhone }}" class="num link-underline hover:link-underline-active">{{ $storePhone }}</a>
                    </p>
                @endif

                @if (! empty($storeEmail))
                    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
                        <i data-lucide="mail" class="h-4 w-4 shrink-0 text-bronze"></i>
                        <a href="mailto:{{ $storeEmail }}" class="link-underline hover:link-underline-active">{{ $storeEmail }}</a>
                    </p>
                @endif
            </div>

            {{-- Catalogue --}}
            <nav aria-label="دسته‌بندی‌ها">
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">فروشگاه</h2>
                <ul class="mt-4 space-y-2.5">
                    <li>
                        <a href="{{ route('catalog.index') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">
                            همه محصولات
                        </a>
                    </li>
                    @foreach ($footerCategories as $category)
                        <li>
                            <a href="{{ route('catalog.index', ['category' => $category->slug]) }}"
                               class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Account --}}
            <nav aria-label="حساب کاربری">
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">حساب من</h2>
                <ul class="mt-4 space-y-2.5">
                    @auth
                        <li><a href="{{ route('account.profile') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">پروفایل</a></li>
                        <li><a href="{{ route('account.orders') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">سفارش‌های من</a></li>
                        <li><a href="{{ route('account.addresses') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">آدرس‌ها</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">ورود</a></li>
                        <li><a href="{{ route('register') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">ثبت‌نام</a></li>
                    @endauth
                    <li><a href="{{ route('cart.index') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">سبد خرید</a></li>
                    <li><a href="{{ route('wishlist.index') }}" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">علاقه‌مندی‌ها</a></li>
                </ul>
            </nav>

            {{-- Newsletter --}}
            <div>
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">خبرنامه</h2>
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    از تازه‌های فروشگاه باخبر شوید.
                </p>

                <form action="{{ route('newsletter.subscribe') }}" method="POST" class="mt-4">
                    @csrf
                    <label for="newsletter-email" class="sr-only">ایمیل</label>
                    <div class="flex">
                        <input
                            id="newsletter-email"
                            type="email"
                            name="email"
                            required
                            dir="ltr"
                            placeholder="you@example.com"
                            class="min-w-0 flex-1 border border-line-strong bg-paper px-3 py-2.5 text-sm placeholder:text-muted-light focus:border-ink focus:outline-none"
                        >
                        <button type="submit"
                                class="shrink-0 bg-ink px-4 py-2.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            عضویت
                        </button>
                    </div>
                </form>

                @if (! empty($storeInstagram))
                    <a href="{{ $storeInstagram }}" target="_blank" rel="noopener noreferrer"
                       class="mt-6 inline-flex items-center gap-2 text-sm text-ink link-underline hover:link-underline-active">
                        <x-instagram-mark />
                        <span dir="ltr">@ak._optic</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="border-t border-line">
        <div class="container-shop flex flex-col items-center justify-between gap-3 pt-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-xs text-muted sm:flex-row">
            <p>{{ $footerNote ?? ('© '.now()->format('Y').' AK Optic — تمام حقوق محفوظ است.') }}</p>

            <ul class="flex flex-wrap items-center gap-4">
                @foreach ($footerPages as $page)
                    <li>
                        <a href="{{ route('page.show', $page->slug) }}" class="link-underline hover:text-ink hover:link-underline-active">
                            {{ $page->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
