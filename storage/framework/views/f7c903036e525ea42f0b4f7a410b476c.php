<?php $__env->startSection('title', $heading.' | '.config('app.name')); ?>

<?php
    $activeBrands = (array) request('brand', []);
    $activeSort = (string) request('sort', 'newest');
    $activeGender = (string) request('gender');
    $minPrice = request('min_price');
    $maxPrice = request('max_price');
?>

<?php $__env->startSection('content'); ?>
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-10 md:py-14">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex items-center gap-2">
                    <li><a href="<?php echo e(route('home')); ?>" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="<?php echo e(route('catalog.index')); ?>" class="hover:text-ink">فروشگاه</a></li>
                    <?php if($activeCategory): ?>
                        <li aria-hidden="true">/</li>
                        <li class="text-ink"><?php echo e($activeCategory->name); ?></li>
                    <?php endif; ?>
                </ol>
            </nav>

            <h1 class="mt-4 text-headline font-semibold text-ink"><?php echo e($heading); ?></h1>

            <p class="num mt-2 text-sm text-muted"><?php echo e($products->total()); ?> محصول</p>
        </div>
    </div>

    <div class="container-shop py-10">
        <div class="grid gap-10 lg:grid-cols-[16rem_1fr]">

            
            <aside class="lg:sticky lg:top-28 lg:self-start" aria-label="فیلترها">
                <form method="GET" action="<?php echo e(route('catalog.index')); ?>" id="filters">
                    <?php if(request('q')): ?>
                        <input type="hidden" name="q" value="<?php echo e(request('q')); ?>">
                    <?php endif; ?>
                    <?php if(request('category')): ?>
                        <input type="hidden" name="category" value="<?php echo e(request('category')); ?>">
                    <?php endif; ?>
                    <input type="hidden" name="sort" value="<?php echo e($activeSort); ?>">

                    
                    <div class="border-b border-line pb-5">
                        <h2 class="text-xs font-semibold tracking-[0.16em] text-ink">دسته‌بندی</h2>
                        <ul class="mt-3 space-y-2">
                            <li>
                                <a href="<?php echo e(route('catalog.index', array_filter(['q' => request('q'), 'sort' => $activeSort]))); ?>"
                                   class="text-sm <?php echo e(! $activeCategory ? 'font-medium text-ink' : 'text-muted hover:text-ink'); ?>">
                                    همه
                                </a>
                            </li>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <a href="<?php echo e(route('catalog.index', array_filter(['category' => $category->slug, 'q' => request('q'), 'sort' => $activeSort]))); ?>"
                                       class="text-sm <?php echo e($activeCategory?->id === $category->id ? 'font-medium text-ink' : 'text-muted hover:text-ink'); ?>">
                                        <?php echo e($category->name); ?>

                                    </a>

                                    <?php if($category->children->isNotEmpty()): ?>
                                        <ul class="mt-1.5 space-y-1.5 border-s border-line ps-3">
                                            <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <li>
                                                    <a href="<?php echo e(route('catalog.index', array_filter(['category' => $child->slug, 'q' => request('q'), 'sort' => $activeSort]))); ?>"
                                                       class="text-[0.8125rem] <?php echo e($activeCategory?->id === $child->id ? 'font-medium text-ink' : 'text-muted hover:text-ink'); ?>">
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

                    
                    <?php if($brands->isNotEmpty()): ?>
                        <fieldset class="border-b border-line py-5">
                            <legend class="text-xs font-semibold tracking-[0.16em] text-ink">برند</legend>
                            <div class="mt-3 space-y-2">
                                <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                        <input type="checkbox" name="brand[]" value="<?php echo e($brand->slug); ?>"
                                               <?php if(in_array($brand->slug, $activeBrands, true)): echo 'checked'; endif; ?>
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                        <?php echo e($brand->name); ?>

                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>

                    
                    <fieldset class="border-b border-line py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">جنسیت</legend>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <?php $__currentLoopData = ['men' => 'مردانه', 'women' => 'زنانه', 'unisex' => 'یونیسکس']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <a href="<?php echo e(route('catalog.index', array_filter(array_merge(request()->except(['gender', 'page']), ['gender' => $activeGender === $value ? null : $value])))); ?>"
                                   class="border px-3 py-1.5 text-xs transition-colors <?php echo e($activeGender === $value ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink'); ?>">
                                    <?php echo e($label); ?>

                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </fieldset>

                    
                    <fieldset class="border-b border-line py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">محدوده قیمت</legend>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="sr-only" for="min_price">از</label>
                            <input id="min_price" name="min_price" type="number" min="0" inputmode="numeric"
                                   value="<?php echo e($minPrice); ?>" placeholder="<?php echo e(number_format($priceBounds['min'])); ?>"
                                   class="num w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                            <span class="text-muted" aria-hidden="true">—</span>

                            <label class="sr-only" for="max_price">تا</label>
                            <input id="max_price" name="max_price" type="number" min="0" inputmode="numeric"
                                   value="<?php echo e($maxPrice); ?>" placeholder="<?php echo e(number_format($priceBounds['max'])); ?>"
                                   class="num w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>
                        <p class="mt-2 text-[0.6875rem] text-muted-light">تومان</p>
                    </fieldset>

                    
                    <fieldset class="py-5">
                        <legend class="text-xs font-semibold tracking-[0.16em] text-ink">وضعیت</legend>
                        <div class="mt-3 space-y-2">
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                <input type="checkbox" name="in_stock" value="1" <?php if(request()->boolean('in_stock')): echo 'checked'; endif; ?>
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فقط موجود
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-muted hover:text-ink">
                                <input type="checkbox" name="on_sale" value="1" <?php if(request()->boolean('on_sale')): echo 'checked'; endif; ?>
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فقط تخفیف‌دار
                            </label>
                        </div>
                    </fieldset>

                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                            اعمال فیلتر
                        </button>
                        <?php if(request()->hasAny(['brand', 'gender', 'min_price', 'max_price', 'in_stock', 'on_sale'])): ?>
                            <a href="<?php echo e(route('catalog.index', array_filter(['category' => request('category'), 'q' => request('q')]))); ?>"
                               class="border border-line-strong px-3 py-2.5 text-sm text-muted transition-colors hover:text-ink">
                                حذف
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </aside>

            
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <p class="text-sm text-muted">
                        نمایش
                        <span class="num"><?php echo e($products->firstItem() ?? 0); ?></span>
                        تا
                        <span class="num"><?php echo e($products->lastItem() ?? 0); ?></span>
                        از
                        <span class="num"><?php echo e($products->total()); ?></span>
                    </p>

                    <form method="GET" action="<?php echo e(route('catalog.index')); ?>" class="flex items-center gap-2">
                        <?php $__currentLoopData = request()->except(['sort', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(is_array($value)): ?>
                                <?php $__currentLoopData = $value; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <input type="hidden" name="<?php echo e($key); ?>[]" value="<?php echo e($item); ?>">
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php else: ?>
                                <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                        <label for="sort" class="text-xs text-muted">مرتب‌سازی</label>
                        <select id="sort" name="sort" onchange="this.form.submit()"
                                class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <?php $__currentLoopData = $sorts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($value); ?>" <?php if($activeSort === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </form>
                </div>

                <?php if($products->isEmpty()): ?>
                    <div class="py-24 text-center">
                        <i data-lucide="search-x" class="mx-auto h-10 w-10 text-line-strong"></i>
                        <p class="mt-4 text-sm text-muted">محصولی با این مشخصات پیدا نشد.</p>
                        <a href="<?php echo e(route('catalog.index')); ?>"
                           class="mt-4 inline-block text-sm text-bronze link-underline hover:link-underline-active">
                            حذف فیلترها
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3 xl:grid-cols-4">
                        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $product,'priority' => $index < 4]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product),'priority' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($index < 4)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <div class="mt-12">
                        <?php echo e($products->links()); ?>

                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/catalog/index.blade.php ENDPATH**/ ?>