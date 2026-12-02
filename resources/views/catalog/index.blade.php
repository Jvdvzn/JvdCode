@extends('layouts.app')

@section('title', $heading.' | '.config('app.name'))

@php
    $activeBrands = (array) request('brand', []);
    $activeSort = (string) request('sort', 'newest');
    $activeGender = (string) request('gender');
    $minPrice = request('min_price');
    $maxPrice = request('max_price');
@endphp

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-10 md:py-14">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-ink">فروشگاه</a></li>
                    @if ($activeCategory)
                        <li aria-hidden="true">/</li>
                        <li class="text-ink">{{ $activeCategory->name }}</li>
                    @endif
                </ol>
            </nav>

            <h1 class="mt-4 text-headline font-semibold text-ink">{{ $heading }}</h1>

            <p class="num mt-2 text-sm text-muted">{{ $products->total() }} محصول</p>
        </div>
    </div>

    <div class="container-shop py-10">
        <div class="grid gap-10 lg:grid-cols-[16rem_1fr]">

            {{-- Filters --}}
            <aside class="lg:sticky lg:top-28 lg:self-start" aria-label="فیلترها" x-data="{ filtersOpen: false }">
                {{-- Long attribute lists are collapsed behind a disclosure on
                     phones so the first product is visible without scrolling. --}}
                <button
                    type="button"
                    class="flex min-h-12 w-full items-center justify-between border border-line-strong bg-paper px-4 py-3 text-sm font-medium text-ink lg:hidden"
                    @click="filtersOpen = ! filtersOpen"
                    :aria-expanded="filtersOpen ? 'true' : 'false'"
                    aria-controls="filters"
                >
                    فیلترها و مرتب‌سازی
                    <i data-lucide="chevron-down" class="h-4 w-4 text-muted transition-transform duration-200" :class="filtersOpen && 'rotate-180'"></i>
                </button>

                <form
                    method="GET"
                    action="{{ route('catalog.index') }}"
                    id="filters"
                    class="mt-4 lg:mt-0"
                    :class="filtersOpen ? 'block' : 'hidden lg:block'"
                >
                    @if (request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    @if (request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <input type="hidden" name="sort" value="{{ $activeSort }}">

                    {{-- Categories --}}
                    <div class="border-b border-line pb-5">
                        <h2 class="text-xs font-semibold tracking-[0.16em] text-ink">دسته‌بندی</h2>
                        <ul class="mt-3 space-y-2">
                            <li>
                                <a href="{{ route('catalog.index', array_filter(['q' => request('q'), 'sort' => $activeSort])) }}"
                                   class="text-sm {{ ! $activeCategory ? 'font-medium text-ink' : 'text-muted hover:text-ink' }}">
                                    همه
                                </a>
                            </li>
                            @foreach ($categories as $category)
                                <li>
                                    <a href="{{ route('catalog.index', array_filter(['category' => $category->slug, 'q' => request('q'), 'sort' => $activeSort])) }}"
                                       class="text-sm {{ $activeCategory?->id === $category->id ? 'font-medium text-ink' : 'text-muted hover:text-ink' }}">
                                        {{ $category->name }}
                                    </a>

                                    @if ($category->children->isNotEmpty())
                                        <ul class="mt-1.5 space-y-1.5 border-s border-line ps-3">
                                            @foreach ($category->children as $child)
                                                <li>
                                                    <a href="{{ route('catalog.index', array_filter(['category' => $child->slug, 'q' => request('q'), 'sort' => $activeSort])) }}"
                                                       class="text-[0.8125rem] {{ $activeCategory?->id === $child->id ? 'font-medium text-ink' : 'text-muted hover:text-ink' }}">
                                                        {{ $child->name }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Brands --}}
                    @if ($brands->isNotEmpty())
                        <fieldset class="border-b border-line py-5">
                            <legend class="text-xs font-semibold tracking-[0.16em] text-ink">برند</legend>
                            <div class="mt-3 space-y-2">
                                @foreach ($brands as $brand)
                                    <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                        <input type="checkbox" name="brand[]" value="{{ $brand->slug }}"
                                               @checked(in_array($brand->slug, $activeBrands, true))
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                        {{ $brand->name }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    {{-- Gender --}}
                    <fieldset class="border-b border-line py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">جنسیت</legend>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach (['men' => 'مردانه', 'women' => 'زنانه', 'unisex' => 'یونیسکس'] as $value => $label)
                                <a href="{{ route('catalog.index', array_filter(array_merge(request()->except(['gender', 'page']), ['gender' => $activeGender === $value ? null : $value]))) }}"
                                   class="border px-3 py-1.5 text-xs transition-colors {{ $activeGender === $value ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Price --}}
                    <fieldset class="border-b border-line py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">محدوده قیمت</legend>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="sr-only" for="min_price">از</label>
                            <input id="min_price" name="min_price" type="number" min="0" inputmode="numeric"
                                   value="{{ $minPrice }}" placeholder="{{ number_format($priceBounds['min']) }}"
                                   class="num w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                            <span class="text-muted" aria-hidden="true">—</span>

                            <label class="sr-only" for="max_price">تا</label>
                            <input id="max_price" name="max_price" type="number" min="0" inputmode="numeric"
                                   value="{{ $maxPrice }}" placeholder="{{ number_format($priceBounds['max']) }}"
                                   class="num w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>
                        <p class="mt-2 text-[0.6875rem] text-muted-light">تومان</p>
                    </fieldset>

                    {{-- Availability --}}
                    <fieldset class="py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">وضعیت</legend>
                        <div class="mt-3 space-y-2">
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                <input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فقط موجود
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                <input type="checkbox" name="on_sale" value="1" @checked(request()->boolean('on_sale'))
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فقط تخفیف‌دار
                            </label>
                        </div>
                    </fieldset>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                            اعمال فیلتر
                        </button>
                        @if (request()->hasAny(['brand', 'gender', 'min_price', 'max_price', 'in_stock', 'on_sale']))
                            <a href="{{ route('catalog.index', array_filter(['category' => request('category'), 'q' => request('q')])) }}"
                               class="border border-line-strong px-3 py-2.5 text-sm text-muted transition-colors hover:text-ink">
                                حذف
                            </a>
                        @endif
                    </div>
                </form>
            </aside>

            {{-- Results --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <p class="text-sm text-muted">
                        نمایش
                        <span class="num">{{ $products->firstItem() ?? 0 }}</span>
                        تا
                        <span class="num">{{ $products->lastItem() ?? 0 }}</span>
                        از
                        <span class="num">{{ $products->total() }}</span>
                    </p>

                    <form method="GET" action="{{ route('catalog.index') }}" class="flex min-w-0 items-center gap-2">
                        @foreach (request()->except(['sort', 'page']) as $key => $value)
                            @if (is_array($value))
                                @foreach ($value as $item)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <label for="sort" class="hidden text-xs text-muted sm:inline">مرتب‌سازی</label>
                        <select id="sort" name="sort" onchange="this.form.submit()"
                                class="min-w-0 max-w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected($activeSort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <div class="py-24 text-center">
                        <i data-lucide="search-x" class="mx-auto h-10 w-10 text-line-strong"></i>
                        <p class="mt-4 text-sm text-muted">محصولی با این مشخصات پیدا نشد.</p>
                        <a href="{{ route('catalog.index') }}"
                           class="mt-4 inline-block text-sm text-bronze link-underline hover:link-underline-active">
                            حذف فیلترها
                        </a>
                    </div>
                @else
                    <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $index => $product)
                            <x-product-card :product="$product" :priority="$index < 4" />
                        @endforeach
                    </div>

                    <div class="mt-12">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
