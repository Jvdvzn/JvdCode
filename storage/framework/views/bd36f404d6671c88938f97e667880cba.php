<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['rating' => 0, 'count' => null, 'size' => 'h-3.5 w-3.5']));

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

foreach (array_filter((['rating' => 0, 'count' => null, 'size' => 'h-3.5 w-3.5']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $rounded = round((float) $rating * 2) / 2;
?>

<div <?php echo e($attributes->merge(['class' => 'flex items-center gap-1.5'])); ?>>
    <div class="flex items-center gap-0.5" role="img" aria-label="امتیاز <?php echo e(number_format((float) $rating, 1)); ?> از ۵">
        <?php for($star = 1; $star <= 5; $star++): ?>
            <?php if($rounded >= $star): ?>
                <i data-lucide="star" class="<?php echo e($size); ?> fill-bronze text-bronze"></i>
            <?php elseif($rounded >= $star - 0.5): ?>
                <i data-lucide="star-half" class="<?php echo e($size); ?> fill-bronze/50 text-bronze"></i>
            <?php else: ?>
                <i data-lucide="star" class="<?php echo e($size); ?> text-line-strong"></i>
            <?php endif; ?>
        <?php endfor; ?>
    </div>

    <?php if($count !== null): ?>
        <span class="num text-xs text-muted">(<?php echo e($count); ?>)</span>
    <?php endif; ?>
</div>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/components/rating-stars.blade.php ENDPATH**/ ?>