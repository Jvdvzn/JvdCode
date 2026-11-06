@php
    $navCategories = $navCategories ?? collect();
@endphp

<header
    x-data="header({ cartCount: {{ (int) $cartCount }} })"
    class="sticky top-0 z-50 border-b transition-colors duration-300"
    :class="scrolled ? 'border-line bg-paper/95 backdrop-blur-sm' : 'border-transparent bg-ivory'"
>
    <div class="container-shop">
        <div class="flex h-[var(--header-height)] items-center justify-between gap-4">

            <button
                type="button"
                class="-ms-2 inline-flex h-10 w-10 items-center justify-center text-ink lg:hidden"
                @click="mobileOpen = true"
                aria-label="باز کردن منو"
            >
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>

            <a href="{{ route('home') }}" class="flex items-baseline gap-2 lg:min-w-52">
                <span class="wordmark text-lg leading-none text-ink">AK Optic</span>
                <span class="hidden text-[0.625rem] tracking-[0.2em] text-muted sm:inline">عینک طبی و آفتابی</span>
            </a>

            <nav class="hidden items-center gap-7 lg:flex" aria-label="ناوبری اصلی">
                <a href="{{ route('catalog.index') }}"
                   class="link-underline text-sm font-medium text-ink hover:link-underline-active">
                    همه محصولات
                </a>

                @foreach ($navCategories as $category)
                    <div class="relative">
                        <a
                            href="{{ route('catalog.index', ['category' => $category->slug]) }}"
                            class="link-underline inline-flex items-center gap-1 text-sm font-medium text-ink hover:link-underline-active"
                            @mouseenter="openMega('cat-{{ $category->id }}')"
                            @focus="openMega('cat-{{ $category->id }}')"
                        >
                            {{ $category->name }}
                            @if ($category->children->isNotEmpty())
                                <i data-lucide="chevron-down" class="h-3.5 w-3.5 text-muted"></i>
                            @endif
                        </a>
                    </div>
                @endforeach
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze"
                    @click="focusSearch()"
                    aria-label="جست‌وجو"
                >
                    <i data-lucide="search" class="h-[1.15rem] w-[1.15rem]"></i>
                </button>

                @auth
                    <a href="{{ route('wishlist.index') }}"
                       class="hidden h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze sm:inline-flex"
                       aria-label="علاقه‌مندی‌ها">
                        <i data-lucide="heart" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>

                    {{-- Signed in: a labelled profile button, icon-only on phones. --}}
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.profile') }}"
                       class="hidden items-center gap-2 border border-line-strong px-3 py-2 text-sm text-ink transition-colors hover:border-ink hover:text-bronze sm:inline-flex"
                       aria-label="پروفایل کاربری">
                        <i data-lucide="user" class="h-4 w-4"></i>
                        <span class="max-w-24 truncate">{{ auth()->user()->name }}</span>
                    </a>

                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.profile') }}"
                       class="inline-flex h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze sm:hidden"
                       aria-label="پروفایل کاربری">
                        <i data-lucide="user" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>
                @else
                    {{-- Guests: explicit sign-in and sign-up actions. --}}
                    <a href="{{ route('login') }}"
                       class="hidden px-2 text-sm font-medium text-ink transition-colors hover:text-bronze sm:inline-flex">
                        ورود
                    </a>

                    <a href="{{ route('register') }}"
                       class="hidden items-center bg-ink px-4 py-2 text-sm font-medium text-ivory transition-opacity hover:opacity-90 sm:inline-flex">
                        ثبت‌نام
                    </a>

                    <a href="{{ route('login') }}"
                       class="inline-flex h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze sm:hidden"
                       aria-label="ورود یا ثبت‌نام">
                        <i data-lucide="user" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>
                @endauth

                <button
                    type="button"
                    class="relative inline-flex h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze"
                    @click="$dispatch('cart:open')"
                    aria-label="سبد خرید"
                >
                    <i data-lucide="shopping-bag" class="h-[1.15rem] w-[1.15rem]"></i>
                    <span
                        x-show="cartCount > 0"
                        x-cloak
                        class="num absolute -top-0.5 -end-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-ink px-1 text-[0.625rem] font-semibold text-ivory"
                        x-text="cartCount"
                    ></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Mega menu: rendered outside the flex row so it spans the full width. --}}
    @foreach ($navCategories as $category)
        @if ($category->children->isNotEmpty())
            <div
                x-show="megaOpen === 'cat-{{ $category->id }}'"
                x-cloak
                x-transition.opacity.duration.150ms
                @mouseleave="closeMega()"
                class="absolute inset-x-0 top-full hidden border-b border-line bg-paper lg:block"
            >
                <div class="container-shop grid gap-10 py-10 md:grid-cols-[1.2fr_2fr]">
                    <div>
                        <p class="eyebrow">دسته‌بندی</p>
                        <h2 class="mt-3 text-title text-ink">{{ $category->name }}</h2>
                        <a href="{{ route('catalog.index', ['category' => $category->slug]) }}"
                           class="mt-4 inline-flex items-center gap-2 text-sm text-bronze link-underline hover:link-underline-active">
                            مشاهده همه
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-x-8 gap-y-3 md:grid-cols-3">
                        @foreach ($category->children as $child)
                            <li>
                                <a href="{{ route('catalog.index', ['category' => $child->slug]) }}"
                                   class="block py-1 text-sm text-ink-mute transition-colors hover:text-ink">
                                    {{ $child->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Search overlay --}}
    <div x-show="searchOpen" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="جست‌وجو">
        <div class="absolute inset-0 bg-ink/40" @click="searchOpen = false"></div>

        <div class="relative mx-auto mt-24 w-[92%] max-w-2xl bg-paper p-6 shadow-2xl">
            <form action="{{ route('search') }}" method="GET" class="flex items-center gap-3 border-b border-line pb-3">
                <i data-lucide="search" class="h-5 w-5 shrink-0 text-muted"></i>
                <input
                    x-ref="searchInput"
                    type="search"
                    name="q"
                    x-model="query"
                    @input.debounce.250ms="suggest()"
                    placeholder="نام محصول، برند یا کد کالا…"
                    class="w-full border-0 bg-transparent p-0 text-base placeholder:text-muted-light focus:outline-none focus:ring-0"
                    autocomplete="off"
                >
                <button type="button" @click="searchOpen = false" aria-label="بستن" class="text-muted hover:text-ink">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </form>

            <div x-show="searching" class="py-6 text-center text-sm text-muted">در حال جست‌وجو…</div>

            <ul x-show="!searching && suggestions.length > 0" class="mt-4 max-h-80 divide-y divide-line overflow-y-auto">
                <template x-for="item in suggestions" :key="item.url">
                    <li>
                        <a :href="item.url" class="flex items-center gap-3 py-3 transition-colors hover:bg-surface">
                            <img :src="item.thumb" alt="" class="h-14 w-14 object-cover" loading="lazy">
                            <span class="flex-1 text-sm text-ink" x-text="item.name"></span>
                            <span class="num text-sm text-muted" x-text="item.price"></span>
                        </a>
                    </li>
                </template>
            </ul>

            <p x-show="!searching && query.length >= 2 && suggestions.length === 0" class="py-6 text-center text-sm text-muted">
                نتیجه‌ای پیدا نشد.
            </p>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="منو">
        <div class="absolute inset-0 bg-ink/40" @click="mobileOpen = false"></div>

        <div
            x-show="mobileOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 end-0 flex w-[85%] max-w-sm flex-col bg-paper"
        >
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <span class="wordmark text-base">AK Optic</span>
                <button type="button" @click="mobileOpen = false" aria-label="بستن منو" class="p-1">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-5 py-4" aria-label="ناوبری موبایل">
                <a href="{{ route('catalog.index') }}" class="block border-b border-line py-3 text-sm font-medium">
                    همه محصولات
                </a>

                @foreach ($navCategories as $category)
                    <div class="border-b border-line py-3" x-data="{ open: false }">
                        <button type="button" class="flex w-full items-center justify-between text-sm font-medium" @click="open = !open">
                            {{ $category->name }}
                            @if ($category->children->isNotEmpty())
                                <i data-lucide="chevron-down" class="h-4 w-4 text-muted transition-transform" :class="open && 'rotate-180'"></i>
                            @endif
                        </button>

                        @if ($category->children->isNotEmpty())
                            <ul x-show="open" x-transition.opacity.duration.200ms class="mt-2 space-y-2 ps-3">
                                @foreach ($category->children as $child)
                                    <li>
                                        <a href="{{ route('catalog.index', ['category' => $child->slug]) }}"
                                           class="block py-1 text-sm text-muted">{{ $child->name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-line px-5 py-4">
                @auth
                    <a href="{{ route('account.profile') }}" class="block py-2 text-sm">حساب کاربری</a>
                    <a href="{{ route('account.orders') }}" class="block py-2 text-sm">سفارش‌های من</a>
                @else
                    <a href="{{ route('login') }}" class="block py-2 text-sm">ورود</a>
                    <a href="{{ route('register') }}" class="block py-2 text-sm">ثبت‌نام</a>
                @endauth
            </div>
        </div>
    </div>
</header>
