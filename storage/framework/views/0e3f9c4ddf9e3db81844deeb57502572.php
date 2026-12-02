<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['product', 'priority' => false]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['product', 'priority' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $variant = $product->activeVariants->first() ?? null;
    $stock = $product->activeVariants->isNotEmpty()
        ? $product->activeVariants->sum('stock')
        : (int) $product->stock;
    $price = $product->priceFor($variant);
    $compareAt = $product->compareAtPriceFor($variant);
    $discount = $product->discountPercent($variant);
?>

<article class="group relative">
    <a href="<?php echo e($product->path()); ?>" class="block">
        <div class="relative overflow-hidden bg-surface">
            <img
                src="<?php echo e($product->thumbnailUrl()); ?>"
                alt="<?php echo e($product->name); ?>"
                class="aspect-[4/5] w-full object-cover transition-transform duration-700 ease-[var(--ease-editorial)] group-hover:scale-[1.04]"
                width="400"
                height="500"
                <?php if($priority): ?> fetchpriority="high" <?php else: ?> loading="lazy" <?php endif; ?>
                decoding="<?php echo e($priority ? 'sync' : 'async'); ?>"
            >

            
            <div class="absolute top-3 start-3 flex flex-col gap-1.5">
                <?php if($discount > 0): ?>
                    <span class="num bg-danger px-2 py-0.5 text-[0.625rem] font-semibold text-white">٪<?php echo e($discount); ?></span>
                <?php endif; ?>

                <?php if($product->is_new): ?>
                    <span class="bg-ink px-2 py-0.5 text-[0.625rem] font-medium text-ivory">جدید</span>
                <?php endif; ?>

                <?php if($stock <= 0): ?>
                    <span class="bg-paper px-2 py-0.5 text-[0.625rem] font-medium text-muted">ناموجود</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-3.5 space-y-1">
            <?php if($product->brand): ?>
                <p class="text-[0.6875rem] tracking-[0.14em] text-muted-light"><?php echo e($product->brand->name); ?></p>
            <?php endif; ?>

            <h3 class="line-clamp-2 text-sm font-medium leading-6 text-ink"><?php echo e($product->name); ?></h3>

            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 pt-0.5">
                <span class="num text-sm font-semibold text-ink"><?php echo e(\App\Support\Money::format($price)); ?></span>
                <?php if($compareAt !== null && $compareAt > $price): ?>
                    <span class="num text-xs text-muted-light line-through"><?php echo e(\App\Support\Money::format($compareAt)); ?></span>
                <?php endif; ?>
                <span class="text-[0.6875rem] text-muted">تومان</span>
            </div>
        </div>
    </a>

    <?php if($product->rating_count > 0): ?>
        <p class="mt-1.5 flex items-center gap-1 text-[0.6875rem] text-muted">
            <i data-lucide="star" class="h-3 w-3 fill-bronze text-bronze"></i>
            <span class="num"><?php echo e(number_format((float) $product->rating_avg, 1)); ?></span>
            <span>(<?php echo e($product->rating_count); ?>)</span>
        </p>
    <?php endif; ?>
</article>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/components/product-card.blade.php ENDPATH**/ ?>