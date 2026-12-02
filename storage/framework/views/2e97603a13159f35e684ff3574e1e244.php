<?php
    $sidebarArticles = $popular ?? collect();
    $latestArticles = $latest ?? collect();
?>

<div class="space-y-8">
    
    <div class="border border-line bg-paper p-5">
        <h2 class="text-sm font-semibold text-ink">جست‌وجو در مجله</h2>
        <form method="GET" action="<?php echo e(route('blog.index')); ?>" class="mt-3 flex">
            <label for="blog-q" class="sr-only">عبارت جست‌وجو</label>
            <input id="blog-q" type="search" name="q" value="<?php echo e($term ?? ''); ?>" placeholder="مثلاً انتخاب فریم"
                   class="h-9 min-w-0 flex-1 border border-line-strong bg-paper px-3 text-xs focus:border-ink focus:outline-none">
            <button type="submit" class="h-9 shrink-0 bg-ink px-3 text-[0.6875rem] text-ivory">جست‌وجو</button>
        </form>
    </div>

    
    <?php if(($categories ?? collect())->isNotEmpty()): ?>
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">دسته‌بندی‌ها</h2>
            <ul class="mt-3 space-y-2">
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li>
                        <a href="<?php echo e(route('blog.category', $category)); ?>"
                           class="flex items-center justify-between text-sm <?php echo e(($activeCategory->id ?? null) === $category->id ? 'font-medium text-ink' : 'text-muted hover:text-ink'); ?>">
                            <span><?php echo e($category->name); ?></span>
                            <span class="num text-[0.625rem] text-muted-light"><?php echo e(\App\Support\Persian::digits($category->articles_count)); ?></span>
                        </a>

                        <?php if($category->children->isNotEmpty()): ?>
                            <ul class="mt-1.5 space-y-1.5 border-s border-line ps-3">
                                <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li>
                                        <a href="<?php echo e(route('blog.category', $child)); ?>"
                                           class="text-[0.8125rem] <?php echo e(($activeCategory->id ?? null) === $child->id ? 'font-medium text-ink' : 'text-muted hover:text-ink'); ?>">
                                            <?php echo e($child->name); ?>

                                        </a>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    
    <?php if($sidebarArticles->isNotEmpty()): ?>
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">پرخواننده‌ترین‌ها</h2>
            <ol class="mt-3 space-y-3">
                <?php $__currentLoopData = $sidebarArticles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex gap-3">
                        <span class="num mt-0.5 text-[0.625rem] text-muted-light"><?php echo e(\App\Support\Persian::digits($index + 1)); ?></span>
                        <a href="<?php echo e(route('blog.show', $item)); ?>" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                            <?php echo e($item->title); ?>

                        </a>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ol>
        </div>
    <?php endif; ?>

    
    <?php if($latestArticles->isNotEmpty()): ?>
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">تازه‌ترین‌ها</h2>
            <ul class="mt-3 space-y-3">
                <?php $__currentLoopData = $latestArticles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li>
                        <a href="<?php echo e(route('blog.show', $item)); ?>" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                            <?php echo e($item->title); ?>

                        </a>
                        <?php if($item->published_at !== null): ?>
                            <p class="num mt-0.5 text-[0.625rem] text-muted-light"><?php echo e(\App\Support\Persian::digits($item->published_at->format('Y/m/d'))); ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    
    <?php if(($tags ?? collect())->isNotEmpty()): ?>
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">برچسب‌ها</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <?php $__currentLoopData = $tags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('blog.tag', $tag)); ?>"
                       class="border px-2.5 py-1 text-[0.6875rem] transition-colors <?php echo e(($activeTag->id ?? null) === $tag->id ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink'); ?>">
                        <?php echo e($tag->name); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/blog/partials/sidebar.blade.php ENDPATH**/ ?>