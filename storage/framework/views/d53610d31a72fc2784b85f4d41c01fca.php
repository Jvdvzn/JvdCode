<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['eyebrow' => null, 'title', 'subtitle' => null, 'link' => null, 'linkLabel' => 'مشاهده همه']));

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

foreach (array_filter((['eyebrow' => null, 'title', 'subtitle' => null, 'link' => null, 'linkLabel' => 'مشاهده همه']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <?php if($eyebrow): ?>
            <p class="eyebrow"><?php echo e($eyebrow); ?></p>
        <?php endif; ?>

        <h2 class="mt-2 text-title font-semibold text-ink md:text-headline"><?php echo e($title); ?></h2>

        <?php if($subtitle): ?>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted"><?php echo e($subtitle); ?></p>
        <?php endif; ?>
    </div>

    <?php if($link): ?>
        <a href="<?php echo e($link); ?>"
           class="inline-flex items-center gap-2 text-sm text-ink link-underline hover:text-bronze hover:link-underline-active">
            <?php echo e($linkLabel); ?>

            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
    <?php endif; ?>
</div>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/components/section-heading.blade.php ENDPATH**/ ?>