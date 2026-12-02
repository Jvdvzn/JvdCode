<?php $__env->startSection('content'); ?>
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-10 md:py-14">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="<?php echo e(route('home')); ?>" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="<?php echo e(route('blog.index')); ?>" class="hover:text-ink">مجله</a></li>
                    <?php if($activeCategory !== null): ?>
                        <li aria-hidden="true">/</li>
                        <li class="text-ink"><?php echo e($activeCategory->name); ?></li>
                    <?php endif; ?>
                    <?php if($activeTag !== null): ?>
                        <li aria-hidden="true">/</li>
                        <li class="text-ink"><?php echo e($activeTag->name); ?></li>
                    <?php endif; ?>
                </ol>
            </nav>

            <p class="eyebrow mt-6">مجله</p>
            <h1 class="mt-3 text-headline font-semibold text-ink"><?php echo e($heading); ?></h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-muted"><?php echo e($intro); ?></p>

            <?php if($term !== ''): ?>
                <p class="mt-4 text-sm text-muted">
                    نتیجه جست‌وجو برای «<span class="text-ink"><?php echo e($term); ?></span>»
                    · <a href="<?php echo e(route('blog.index')); ?>" class="text-bronze link-underline hover:link-underline-active">حذف جست‌وجو</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="container-shop py-10">
        <div class="grid gap-10 lg:grid-cols-[1fr_18rem]">
            <div>
                <?php if(($categories ?? collect())->isNotEmpty()): ?>
                    <div class="mb-8 flex flex-wrap gap-2" aria-label="دسته‌بندی‌های مجله">
                        <a href="<?php echo e(route('blog.index')); ?>"
                           class="border px-3 py-1.5 text-xs transition-colors <?php echo e($activeCategory === null ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink'); ?>">
                            همه
                        </a>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('blog.category', $category)); ?>"
                               class="border px-3 py-1.5 text-xs transition-colors <?php echo e(($activeCategory->id ?? null) === $category->id ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink'); ?>">
                                <?php echo e($category->name); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <?php if($articles->isEmpty()): ?>
                    <div class="border border-line bg-paper py-24 text-center">
                        <i data-lucide="search-x" class="mx-auto h-9 w-9 text-line-strong"></i>
                        <p class="mt-4 text-sm text-muted">مقاله‌ای با این مشخصات پیدا نشد.</p>
                        <a href="<?php echo e(route('blog.index')); ?>" class="mt-4 inline-block text-sm text-bronze link-underline hover:link-underline-active">
                            مشاهده همه مقالات
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <?php $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $article): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if (isset($component)) { $__componentOriginal6a0bd6cb4c22c12505d523f802edfba3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6a0bd6cb4c22c12505d523f802edfba3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.blog.card','data' => ['article' => $article]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('blog.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['article' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($article)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6a0bd6cb4c22c12505d523f802edfba3)): ?>
<?php $attributes = $__attributesOriginal6a0bd6cb4c22c12505d523f802edfba3; ?>
<?php unset($__attributesOriginal6a0bd6cb4c22c12505d523f802edfba3); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6a0bd6cb4c22c12505d523f802edfba3)): ?>
<?php $component = $__componentOriginal6a0bd6cb4c22c12505d523f802edfba3; ?>
<?php unset($__componentOriginal6a0bd6cb4c22c12505d523f802edfba3); ?>
<?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <div class="mt-12">
                        <?php echo e($articles->links()); ?>

                    </div>
                <?php endif; ?>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start" aria-label="ستون کنار مجله">
                <?php echo $__env->make('blog.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </aside>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/blog/index.blade.php ENDPATH**/ ?>