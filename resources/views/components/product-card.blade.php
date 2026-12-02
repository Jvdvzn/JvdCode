@props(['product', 'priority' => false])

@php
    $variant = $product->activeVariants->first() ?? null;
    $stock = $product->activeVariants->isNotEmpty()
        ? $product->activeVariants->sum('stock')
        : (int) $product->stock;
    $price = $product->priceFor($variant);
    $compareAt = $product->compareAtPriceFor($variant);
    $discount = $product->discountPercent($variant);
@endphp

<article class="group relative">
    <a href="{{ $product->path() }}" class="block">
        <div class="relative overflow-hidden bg-surface">
            <img
                src="{{ $product->thumbnailUrl() }}"
                alt="{{ $product->name }}"
                class="aspect-[4/5] w-full object-cover transition-transform duration-700 ease-[var(--ease-editorial)] group-hover:scale-[1.04]"
                width="400"
                height="500"
                @if ($priority) fetchpriority="high" @else loading="lazy" @endif
                decoding="{{ $priority ? 'sync' : 'async' }}"
            >

            {{-- Badges --}}
            <div class="absolute top-3 start-3 flex flex-col gap-1.5">
                @if ($discount > 0)
                    <span class="num bg-danger px-2 py-0.5 text-[0.625rem] font-semibold text-white">٪{{ $discount }}</span>
                @endif

                @if ($product->is_new)
                    <span class="bg-ink px-2 py-0.5 text-[0.625rem] font-medium text-ivory">جدید</span>
                @endif

                @if ($stock <= 0)
                    <span class="bg-paper px-2 py-0.5 text-[0.625rem] font-medium text-muted">ناموجود</span>
                @endif
            </div>
        </div>

        <div class="mt-3.5 space-y-1">
            @if ($product->brand)
                <p class="text-[0.6875rem] tracking-[0.14em] text-muted-light">{{ $product->brand->name }}</p>
            @endif

            <h3 class="line-clamp-2 text-sm font-medium leading-6 text-ink">{{ $product->name }}</h3>

            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 pt-0.5">
                <span class="num text-sm font-semibold text-ink">{{ \App\Support\Money::format($price) }}</span>
                @if ($compareAt !== null && $compareAt > $price)
                    <span class="num text-xs text-muted-light line-through">{{ \App\Support\Money::format($compareAt) }}</span>
                @endif
                <span class="text-[0.6875rem] text-muted">تومان</span>
            </div>
        </div>
    </a>

    @if ($product->rating_count > 0)
        <p class="mt-1.5 flex items-center gap-1 text-[0.6875rem] text-muted">
            <i data-lucide="star" class="h-3 w-3 fill-bronze text-bronze"></i>
            <span class="num">{{ number_format((float) $product->rating_avg, 1) }}</span>
            <span>({{ $product->rating_count }})</span>
        </p>
    @endif
</article>
