<?php
    $navCategories = $navCategories ?? collect();
    $activeCategorySlug = (string) request('category');
    $onCatalog = request()->routeIs('catalog.*');
    $isLoggedIn = auth()->check();
?>

<header
    class="sticky top-0 z-50 border-b transition-colors duration-300"
    :class="scrolled ? 'border-line bg-paper/95 backdrop-blur-sm' : 'border-transparent bg-ivory'"
>
    <div class="container-shop">
        <div class="flex h-[var(--header-height)] items-center justify-between gap-2 sm:gap-4">

            
            <button
                type="button"
                class="-ms-2.5 inline-flex h-11 w-11 shrink-0 items-center justify-center text-ink lg:hidden"
                @click="openMobile($event.currentTarget)"
                aria-controls="mobile-nav"
                :aria-expanded="(mobileOpen ? 'true' : 'false')"
                aria-label="باز کردن منو"
            >
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>

            <a href="<?php echo e(route('home')); ?>" class="flex shrink-0 items-baseline gap-2 lg:min-w-52">
                <span class="wordmark text-lg leading-none text-ink">AK Optic</span>
                <span class="hidden text-[0.625rem] tracking-[0.2em] text-muted sm:inline">عینک طبی و آفتابی</span>
            </a>

            <nav class="hidden items-center gap-7 lg:flex" aria-label="ناوبری اصلی">
                <a href="<?php echo e(route('catalog.index')); ?>"
                   class="link-underline text-sm font-medium text-ink hover:link-underline-active <?php echo e($onCatalog && $activeCategorySlug === '' ? 'link-underline-active' : ''); ?>">
                    همه محصولات
                </a>

                <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="relative">
                        <a
                            href="<?php echo e(route('catalog.index', ['category' => $category->slug])); ?>"
                            class="link-underline inline-flex items-center gap-1 text-sm font-medium text-ink hover:link-underline-active <?php echo e($activeCategorySlug === $category->slug ? 'link-underline-active' : ''); ?>"
                            @mouseenter="openMega('cat-<?php echo e($category->id); ?>')"
                            @focus="openMega('cat-<?php echo e($category->id); ?>')"
                        >
                            <?php echo e($category->name); ?>

                            <?php if($category->children->isNotEmpty()): ?>
                                <i data-lucide="chevron-down" class="h-3.5 w-3.5 text-muted"></i>
                            <?php endif; ?>
                        </a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>

            <div class="flex items-center gap-0.5 sm:gap-2">
                <button
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center text-ink transition-colors hover:text-bronze sm:h-10 sm:w-10"
                    @click="openSearch($event.currentTarget)"
                    aria-label="جست‌وجو"
                >
                    <i data-lucide="search" class="h-[1.15rem] w-[1.15rem]"></i>
                </button>

                <?php if(auth()->guard()->check()): ?>
                    <a href="<?php echo e(route('wishlist.index')); ?>"
                       class="hidden h-10 w-10 items-center justify-center text-ink transition-colors hover:text-bronze sm:inline-flex"
                       aria-label="علاقه‌مندی‌ها">
                        <i data-lucide="heart" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>

                    
                    <a href="<?php echo e(auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.profile')); ?>"
                       class="hidden items-center gap-2 border border-line-strong px-3 py-2 text-sm text-ink transition-colors hover:border-ink hover:text-bronze sm:inline-flex"
                       aria-label="پروفایل کاربری">
                        <i data-lucide="user" class="h-4 w-4"></i>
                        <span class="max-w-24 truncate"><?php echo e(auth()->user()->name); ?></span>
                    </a>

                    <a href="<?php echo e(auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.profile')); ?>"
                       class="inline-flex h-11 w-11 items-center justify-center text-ink transition-colors hover:text-bronze sm:hidden"
                       aria-label="پروفایل کاربری">
                        <i data-lucide="user" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>
                <?php else: ?>
                    
                    <a href="<?php echo e(route('login')); ?>"
                       class="hidden px-2 text-sm font-medium text-ink transition-colors hover:text-bronze sm:inline-flex">
                        ورود
                    </a>

                    <a href="<?php echo e(route('register')); ?>"
                       class="hidden items-center bg-ink px-4 py-2 text-sm font-medium text-ivory transition-opacity hover:opacity-90 sm:inline-flex">
                        ثبت‌نام
                    </a>

                    <a href="<?php echo e(route('login')); ?>"
                       class="inline-flex h-11 w-11 items-center justify-center text-ink transition-colors hover:text-bronze sm:hidden"
                       aria-label="ورود یا ثبت‌نام">
                        <i data-lucide="user" class="h-[1.15rem] w-[1.15rem]"></i>
                    </a>
                <?php endif; ?>

                <button
                    type="button"
                    class="relative inline-flex h-11 w-11 items-center justify-center text-ink transition-colors hover:text-bronze sm:h-10 sm:w-10"
                    @click="$dispatch('cart:open')"
                    aria-label="سبد خرید"
                >
                    <i data-lucide="shopping-bag" class="h-[1.15rem] w-[1.15rem]"></i>
                    <span
                        x-show="cartCount > 0"
                        x-cloak
                        class="num absolute top-0.5 end-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-ink px-1 text-[0.625rem] font-semibold text-ivory"
                        x-text="cartCount"
                    ></span>
                </button>
            </div>
        </div>
    </div>

    
    <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($category->children->isNotEmpty()): ?>
            <div
                x-show="megaOpen === 'cat-<?php echo e($category->id); ?>'"
                x-cloak
                x-transition.opacity.duration.150ms
                @mouseleave="closeMega()"
                class="absolute inset-x-0 top-full hidden border-b border-line bg-paper lg:block"
            >
                <div class="container-shop grid gap-10 py-10 md:grid-cols-[1.2fr_2fr]">
                    <div>
                        <p class="eyebrow">دسته‌بندی</p>
                        <h2 class="mt-3 text-title text-ink"><?php echo e($category->name); ?></h2>
                        <a href="<?php echo e(route('catalog.index', ['category' => $category->slug])); ?>"
                           class="mt-4 inline-flex items-center gap-2 text-sm text-bronze link-underline hover:link-underline-active">
                            مشاهده همه
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        </a>
                    </div>

                    <ul class="grid grid-cols-2 gap-x-8 gap-y-3 md:grid-cols-3">
                        <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <a href="<?php echo e(route('catalog.index', ['category' => $child->slug])); ?>"
                                   class="block py-1 text-sm text-ink-mute transition-colors hover:text-ink">
                                    <?php echo e($child->name); ?>

                                </a>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</header>

    

    
    <div
        x-show="searchOpen"
        x-cloak
        id="search-overlay"
        class="fixed inset-0 z-[80]"
        role="dialog"
        aria-modal="true"
        aria-label="جست‌وجو"
        @keydown.escape.window="closeSearch()"
    >
        <div class="absolute inset-0 bg-ink/45" @click="closeSearch()" aria-hidden="true"></div>

        <div
            x-ref="searchPanel"
            tabindex="-1"
            class="relative mx-auto mt-[max(1rem,env(safe-area-inset-top))] mb-4 w-[calc(100%-2rem)] max-w-2xl bg-paper p-4 shadow-2xl focus:outline-none sm:p-6"
            @keydown.tab="trapFocus($event, 'searchPanel')"
        >
            <form action="<?php echo e(route('search')); ?>" method="GET" class="flex items-center gap-3 border-b border-line pb-3">
                <i data-lucide="search" class="h-5 w-5 shrink-0 text-muted"></i>
                <input
                    x-ref="searchInput"
                    type="search"
                    name="q"
                    x-model="query"
                    @input.debounce.250ms="suggest()"
                    placeholder="نام محصول، برند یا کد کالا…"
                    class="w-full min-w-0 border-0 bg-transparent p-0 text-base placeholder:text-muted-light focus:outline-none focus:ring-0"
                    autocomplete="off"
                >
                <button type="button" @click="closeSearch()" aria-label="بستن" class="-me-2 inline-flex h-11 w-11 shrink-0 items-center justify-center text-muted hover:text-ink">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </form>

            <div x-show="searching" class="py-6 text-center text-sm text-muted">در حال جست‌وجو…</div>

            <ul x-show="!searching && suggestions.length > 0" class="mt-4 max-h-[50dvh] divide-y divide-line overflow-y-auto overscroll-contain">
                <template x-for="item in suggestions" :key="item.url">
                    <li>
                        <a :href="item.url" class="flex items-center gap-3 py-3 transition-colors hover:bg-surface">
                            <img :src="item.thumb" alt="" class="h-14 w-14 shrink-0 object-cover" loading="lazy">
                            <span class="min-w-0 flex-1 truncate text-sm text-ink" x-text="item.name"></span>
                            <span class="num shrink-0 text-sm text-muted" x-text="item.price"></span>
                        </a>
                    </li>
                </template>
            </ul>

            <p x-show="!searching && query.length >= 2 && suggestions.length === 0" class="py-6 text-center text-sm text-muted">
                نتیجه‌ای پیدا نشد.
            </p>
        </div>
    </div>

    
    <div
        x-show="mobileOpen"
        x-cloak
        id="mobile-nav"
        class="fixed inset-0 z-[90] lg:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="منوی اصلی"
    >
        <div
            class="absolute inset-0 bg-ink/45"
            @click="closeMobile()"
            aria-hidden="true"
            x-show="mobileOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        ></div>

        <div
            x-ref="mobilePanel"
            tabindex="-1"
            class="absolute inset-y-0 start-0 flex h-dvh w-[min(21.5rem,88vw)] flex-col border-e border-line bg-paper shadow-2xl focus:outline-none"
            style="padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom);"
            x-transition:enter="transition ease-[var(--ease-editorial)] duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            @keydown.tab="trapFocus($event, 'mobilePanel')"
        >
            <div class="flex shrink-0 items-center justify-between border-b border-line px-4 py-3">
                <a href="<?php echo e(route('home')); ?>" class="wordmark text-base text-ink">AK Optic</a>

                <button
                    type="button"
                    x-ref="mobileClose"
                    @click="closeMobile()"
                    aria-label="بستن منو"
                    class="-me-2 inline-flex h-11 w-11 items-center justify-center text-ink transition-colors hover:text-bronze"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <nav class="nav-scroll flex-1 overflow-y-auto overscroll-contain px-4 py-5" aria-label="ناوبری موبایل">
                <p class="eyebrow">فروشگاه</p>

                <a href="<?php echo e(route('catalog.index')); ?>"
                   class="mt-2 flex min-h-12 items-center border-b border-line py-3 text-[0.9375rem] font-medium <?php echo e($onCatalog && $activeCategorySlug === '' ? 'text-bronze' : 'text-ink'); ?>"
                   <?php if($onCatalog && $activeCategorySlug === ''): ?> aria-current="page" <?php endif; ?>>
                    همه محصولات
                </a>

                <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $isActive = $activeCategorySlug === $category->slug;
                        $hasChildren = $category->children->isNotEmpty();
                        $childActive = $hasChildren && $category->children->contains(fn ($child) => $child->slug === $activeCategorySlug);
                    ?>

                    <div class="border-b border-line" x-data="{ open: <?php echo e($childActive ? 'true' : 'false'); ?> }">
                        <div class="flex items-stretch">
                            <a href="<?php echo e(route('catalog.index', ['category' => $category->slug])); ?>"
                               class="flex min-h-12 flex-1 items-center py-3 text-[0.9375rem] font-medium <?php echo e($isActive || $childActive ? 'text-bronze' : 'text-ink'); ?>"
                               <?php if($isActive): ?> aria-current="page" <?php endif; ?>>
                                <?php echo e($category->name); ?>

                            </a>

                            <?php if($hasChildren): ?>
                                <button
                                    type="button"
                                    class="-me-2 flex w-11 shrink-0 items-center justify-center text-muted transition-colors hover:text-ink"
                                    @click="open = ! open"
                                    :aria-expanded="open ? 'true' : 'false'"
                                    aria-controls="mobile-submenu-<?php echo e($category->id); ?>"
                                    aria-label="زیرمنوی <?php echo e($category->name); ?>"
                                >
                                    <i data-lucide="chevron-down"
                                       class="h-4 w-4 transition-transform duration-200"
                                       :class="open && 'rotate-180'"></i>
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if($hasChildren): ?>
                            <ul
                                id="mobile-submenu-<?php echo e($category->id); ?>"
                                x-show="open"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="pb-2"
                            >
                                <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="<?php echo e(route('catalog.index', ['category' => $child->slug])); ?>"
                                       class="flex min-h-11 items-center px-3 py-2.5 text-sm <?php echo e($activeCategorySlug === $child->slug ? 'bg-ivory-deep font-medium text-ink' : 'text-muted'); ?>"
                                       <?php if($activeCategorySlug === $child->slug): ?> aria-current="page" <?php endif; ?>>
                                        <?php echo e($child->name); ?>

                                    </a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <p class="eyebrow mt-8">حساب من</p>

                <div class="mt-2 border-b border-line">
                    <?php if(auth()->guard()->check()): ?>
                        <a href="<?php echo e(auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.profile')); ?>"
                           class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                            <i data-lucide="user" class="h-4 w-4 text-muted"></i>
                            <?php echo e(auth()->user()->isAdmin() ? 'پنل مدیریت' : 'اطلاعات حساب'); ?>

                        </a>
                        <a href="<?php echo e(route('account.orders')); ?>" class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                            <i data-lucide="package" class="h-4 w-4 text-muted"></i>
                            سفارش‌های من
                        </a>
                        <a href="<?php echo e(route('wishlist.index')); ?>" class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                            <i data-lucide="heart" class="h-4 w-4 text-muted"></i>
                            علاقه‌مندی‌ها
                        </a>
                    <?php else: ?>
                        <a href="<?php echo e(route('login')); ?>" class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                            <i data-lucide="user" class="h-4 w-4 text-muted"></i>
                            ورود
                        </a>
                        <a href="<?php echo e(route('register')); ?>" class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                            <i data-lucide="user-plus" class="h-4 w-4 text-muted"></i>
                            ثبت‌نام
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo e(route('cart.index')); ?>" class="flex min-h-12 items-center gap-3 py-3 text-[0.9375rem] text-ink">
                        <i data-lucide="shopping-bag" class="h-4 w-4 text-muted"></i>
                        سبد خرید
                    </a>
                </div>
            </nav>

            
            <div class="shrink-0 border-t border-line px-4 py-4">
                <a href="<?php echo e(route('catalog.index')); ?>"
                   class="flex min-h-12 items-center justify-center bg-ink px-5 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                    مشاهده محصولات
                </a>
            </div>
        </div>
    </div>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/header.blade.php ENDPATH**/ ?>