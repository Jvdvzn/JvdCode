<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'پنل مدیریت') | {{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink antialiased">

@php
    $adminNav = [
        ['group' => 'فروش', 'items' => [
            ['route' => 'admin.dashboard', 'label' => 'داشبورد', 'icon' => 'layout-dashboard', 'match' => 'admin.dashboard'],
            ['route' => 'admin.orders.index', 'label' => 'سفارش‌ها', 'icon' => 'package', 'match' => 'admin.orders.*'],
        ]],
        ['group' => 'کاتالوگ', 'items' => [
            ['route' => 'admin.products.index', 'label' => 'محصولات', 'icon' => 'glasses', 'match' => 'admin.products.*'],
            ['route' => 'admin.categories.index', 'label' => 'دسته‌بندی‌ها', 'icon' => 'folder-tree', 'match' => 'admin.categories.*'],
            ['route' => 'admin.brands.index', 'label' => 'برندها', 'icon' => 'tag', 'match' => 'admin.brands.*'],
            ['route' => 'admin.collections.index', 'label' => 'کالکشن‌ها', 'icon' => 'layers', 'match' => 'admin.collections.*'],
            ['route' => 'admin.inventory.index', 'label' => 'موجودی', 'icon' => 'boxes', 'match' => 'admin.inventory.*'],
        ]],
        ['group' => 'مشتریان', 'items' => [
            ['route' => 'admin.customers.index', 'label' => 'مشتریان', 'icon' => 'users', 'match' => 'admin.customers.*'],
            ['route' => 'admin.reviews.index', 'label' => 'نظرات', 'icon' => 'message-square', 'match' => 'admin.reviews.*'],
        ]],
        ['group' => 'بازاریابی', 'items' => [
            ['route' => 'admin.coupons.index', 'label' => 'کدهای تخفیف', 'icon' => 'ticket-percent', 'match' => 'admin.coupons.*'],
            ['route' => 'admin.content.index', 'label' => 'محتوای صفحه اصلی', 'icon' => 'layout-template', 'match' => 'admin.content.*'],
        ]],
        ['group' => 'سیستم', 'items' => [
            ['route' => 'admin.settings.index', 'label' => 'تنظیمات', 'icon' => 'settings', 'match' => 'admin.settings.*'],
            ['route' => 'admin.users.index', 'label' => 'کارکنان', 'icon' => 'shield-check', 'match' => 'admin.users.*'],
            ['route' => 'admin.activity.index', 'label' => 'گزارش فعالیت', 'icon' => 'scroll-text', 'match' => 'admin.activity.*'],
        ]],
    ];
@endphp

<div x-data="{ collapsed: false, mobileOpen: false }" class="min-h-screen">

    {{-- Sidebar --}}
    <aside
        class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-line bg-paper transition-transform duration-300"
        :class="collapsed ? 'lg:w-[4.5rem]' : 'lg:w-64'"
        :style="mobileOpen ? 'transform: translateX(0)' : ''"
        x-bind:class="! mobileOpen && 'max-lg:-translate-x-full'"
        aria-label="ناوبری مدیریت"
    >
        <div class="flex h-16 items-center justify-between border-b border-line px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                <span class="wordmark text-sm text-ink">AK</span>
                <span x-show="! collapsed" x-cloak class="text-xs text-muted">پنل مدیریت</span>
            </a>

            <button type="button" class="hidden text-muted hover:text-ink lg:block"
                    @click="collapsed = ! collapsed" aria-label="جمع کردن منو">
                <i data-lucide="panel-right-close" class="h-4 w-4"></i>
            </button>

            <button type="button" class="text-muted hover:text-ink lg:hidden"
                    @click="mobileOpen = false" aria-label="بستن منو">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-2 py-4">
            @foreach ($adminNav as $group)
                <p x-show="! collapsed" x-cloak class="px-3 pb-1.5 pt-4 text-[0.625rem] font-semibold tracking-[0.16em] text-muted-light">
                    {{ $group['group'] }}
                </p>

                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ route($item['route']) }}"
                               title="{{ $item['label'] }}"
                               class="flex items-center gap-3 px-3 py-2 text-[0.8125rem] transition-colors
                                      @if (request()->routeIs($item['match']))
                                          bg-ivory-deep font-medium text-ink
                                      @else
                                          text-muted hover:bg-surface hover:text-ink
                                      @endif">
                                <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4 shrink-0"></i>
                                <span x-show="! collapsed" x-cloak class="truncate">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="border-t border-line p-2">
            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="flex items-center gap-3 px-3 py-2 text-[0.8125rem] text-muted transition-colors hover:bg-surface hover:text-ink">
                <i data-lucide="external-link" class="h-4 w-4 shrink-0"></i>
                <span x-show="! collapsed" x-cloak>مشاهده سایت</span>
            </a>
        </div>
    </aside>

    {{-- Mobile backdrop --}}
    <div x-show="mobileOpen" x-cloak @click="mobileOpen = false" class="fixed inset-0 z-30 bg-ink/40 lg:hidden"></div>

    {{-- Content --}}
    <div class="transition-[margin] duration-300" :class="collapsed ? 'lg:ms-[4.5rem]' : 'lg:ms-64'">

        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-line bg-paper/95 px-4 backdrop-blur-sm md:px-6">
            <div class="flex items-center gap-3">
                <button type="button" class="text-muted hover:text-ink lg:hidden"
                        @click="mobileOpen = true" aria-label="باز کردن منو">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>

                <div>
                    <h1 class="text-sm font-semibold text-ink">@yield('heading', 'داشبورد')</h1>
                    @hasSection('subheading')
                        <p class="mt-0.5 text-[0.6875rem] text-muted">@yield('subheading')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                @hasSection('actions')
                    @yield('actions')
                @endif

                <div class="flex items-center gap-2 border-s border-line ps-3" x-data="{ open: false }">
                    <button type="button" @click="open = ! open"
                            class="flex items-center gap-2 text-xs text-muted hover:text-ink">
                        <span class="flex h-8 w-8 items-center justify-center bg-ivory-deep text-[0.6875rem] font-semibold text-ink">
                            {{ auth()->user()->initials() }}
                        </span>
                        <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                        <i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>
                    </button>

                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute end-4 top-14 w-44 border border-line bg-paper py-1 shadow-sm">
                        <a href="{{ route('account.profile') }}" class="block px-4 py-2 text-xs text-muted hover:bg-surface hover:text-ink">
                            حساب من
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start text-xs text-danger hover:bg-surface">
                                خروج
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-4 md:p-6">
            @if (session('status'))
                <div class="mb-5 border border-success/30 bg-success-wash px-4 py-3 text-sm text-success">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    window.akCsrf = @json(csrf_token());
    window.akRoutes = {
        suggest: @json(route('suggest')),
        cartAdd: @json(route('cart.add')),
        cartDrawer: @json(route('cart.drawer')),
    };
    window.akBoot = { cartCount: 0, cartSubtotal: 0 };
</script>

@stack('scripts')
</body>
</html>
