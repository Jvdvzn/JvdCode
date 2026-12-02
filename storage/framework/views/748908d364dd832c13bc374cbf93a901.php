<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['article', 'compact' => false]));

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

foreach (array_filter((['article', 'compact' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $image = \App\Support\Media::url($article->featured_image);
?>

<article class="group flex flex-col border border-line bg-paper">
    <a href="<?php echo e(route('blog.show', $article)); ?>" class="relative block overflow-hidden bg-surface <?php echo e($compact ? 'aspect-[16/10]' : 'aspect-[16/9]'); ?>">
        <?php if($image !== null): ?>
            <img src="<?php echo e($image); ?>" alt="<?php echo e($article->title); ?>"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        <?php else: ?>
            <span class="flex h-full w-full items-center justify-center bg-ivory-deep">
                <span class="wordmark text-lg text-muted-light"><?php echo e(\App\Support\StoreContact::name()); ?></span>
            </span>
        <?php endif; ?>
    </a>

    <div class="flex flex-1 flex-col p-5">
        <?php if($article->category !== null): ?>
            <a href="<?php echo e(route('blog.category', $article->category)); ?>"
               class="eyebrow text-bronze hover:underline"><?php echo e($article->category->name); ?></a>
        <?php endif; ?>

        <h2 class="mt-2 text-base font-semibold leading-7 text-ink">
            <a href="<?php echo e(route('blog.show', $article)); ?>" class="hover:text-bronze"><?php echo e($article->title); ?></a>
        </h2>

        <?php if(! $compact && filled($article->excerpt)): ?>
            <p class="mt-2 line-clamp-3 text-sm leading-7 text-muted"><?php echo e($article->excerpt); ?></p>
        <?php endif; ?>

        <div class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-4 text-[0.6875rem] text-muted-light">
            <?php if($article->published_at !== null): ?>
                <span class="num"><?php echo e(\App\Support\Persian::digits($article->published_at->format('Y/m/d'))); ?></span>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <span class="num"><?php echo e(\App\Support\Persian::digits($article->readingMinutes())); ?> دقیقه مطالعه</span>
        </div>
    </div>
</article>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/components/blog/card.blade.php ENDPATH**/ ?>