<?php $__env->startSection('title', 'سبد خرید | '.config('app.name')); ?>

<?php $__env->startSection('content'); ?>
    <div class="container-shop py-12">
        <h1 class="text-headline font-semibold text-ink">سبد خرید</h1>

        <?php if($items->isEmpty()): ?>
            <div class="mt-16 border border-line bg-paper py-20 text-center">
                <i data-lucide="shopping-bag" class="mx-auto h-10 w-10 text-line-strong"></i>
                <p class="mt-4 text-sm text-muted">سبد خرید شما خالی است.</p>
                <a href="<?php echo e(route('catalog.index')); ?>"
                   class="mt-6 inline-block bg-ink px-7 py-3 text-sm text-ivory transition-opacity hover:opacity-90">
                    مشاهده محصولات
                </a>
            </div>
        <?php else: ?>
            <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_22rem]">
                
                <div>
                    <ul class="divide-y divide-line border-y border-line">
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $product = $item->product;
                                $variant = $item->variant;
                                $unitPrice = $product?->priceFor($variant) ?? 0;
                                $available = $product ? app(\App\Services\InventoryService::class)->availableFor($product, $variant) : 0;
                            ?>

                            <li class="flex gap-4 py-5">
                                <a href="<?php echo e($product?->path() ?? '#'); ?>" class="shrink-0">
                                    <img src="<?php echo e($product?->thumbnailUrl() ?? asset('images/placeholder-product.svg')); ?>"
                                         alt="<?php echo e($product?->name); ?>"
                                         class="h-28 w-24 bg-surface object-cover" loading="lazy">
                                </a>

                                <div class="flex min-w-0 flex-1 flex-col justify-between">
                                    <div>
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="min-w-0">
                                                <a href="<?php echo e($product?->path() ?? '#'); ?>"
                                                   class="block text-sm font-medium text-ink hover:text-bronze">
                                                    <?php echo e($product?->name ?? 'محصول حذف‌شده'); ?>

                                                </a>
                                                <?php if($variant): ?>
                                                    <p class="mt-1 text-xs text-muted"><?php echo e($variant->name); ?></p>
                                                <?php endif; ?>
                                            </div>

                                            <form action="<?php echo e(route('cart.remove', $item)); ?>" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="text-muted transition-colors hover:text-danger" aria-label="حذف">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <?php if($available <= 0): ?>
                                            <p class="mt-2 text-xs text-danger">این کالا در حال حاضر ناموجود است.</p>
                                        <?php elseif($available < $item->quantity): ?>
                                            <p class="mt-2 text-xs text-warning">فقط <?php echo e($available); ?> عدد موجود است.</p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                                        <form action="<?php echo e(route('cart.update', $item)); ?>" method="POST" class="flex items-center">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('PATCH'); ?>

                                            <div class="inline-flex items-center border border-line-strong">
                                                <button type="submit" name="quantity" value="<?php echo e(max(0, $item->quantity - 1)); ?>"
                                                        class="px-2.5 py-1.5 text-ink" aria-label="کاهش">
                                                    <i data-lucide="minus" class="h-3.5 w-3.5"></i>
                                                </button>
                                                <span class="num w-9 text-center text-sm"><?php echo e(\App\Support\Persian::digits($item->quantity)); ?></span>
                                                <button type="submit" name="quantity" value="<?php echo e($item->quantity + 1); ?>"
                                                        class="px-2.5 py-1.5 text-ink" aria-label="افزایش">
                                                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                                </button>
                                            </div>
                                        </form>

                                        <p class="num text-sm font-semibold text-ink">
                                            <?php echo e(\App\Support\Money::format($unitPrice * $item->quantity)); ?>

                                            <span class="text-xs font-normal text-muted">تومان</span>
                                        </p>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <a href="<?php echo e(route('catalog.index')); ?>" class="text-sm text-ink link-underline hover:link-underline-active">
                            ادامه خرید
                        </a>

                        <form action="<?php echo e(route('cart.clear')); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="text-sm text-muted transition-colors hover:text-danger">
                                خالی کردن سبد
                            </button>
                        </form>
                    </div>
                </div>

                
                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="border border-line bg-paper p-6">
                        <h2 class="text-sm font-semibold tracking-wide text-ink">خلاصه سفارش</h2>

                        
                        <div class="mt-5">
                            <?php if($couponCode): ?>
                                <div class="flex items-center justify-between border border-success/30 bg-success-wash px-3 py-2">
                                    <span class="num text-xs text-success"><?php echo e($couponCode); ?></span>
                                    <form action="<?php echo e(route('cart.coupon.remove')); ?>" method="POST">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-xs text-success/70 hover:text-success">حذف</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <form action="<?php echo e(route('cart.coupon')); ?>" method="POST" class="flex">
                                    <?php echo csrf_field(); ?>
                                    <label for="coupon" class="sr-only">کد تخفیف</label>
                                    <input id="coupon" type="text" name="code" dir="ltr" placeholder="کد تخفیف"
                                           class="min-w-0 flex-1 border border-line-strong bg-paper px-3 py-2 text-xs uppercase placeholder:normal-case focus:border-ink focus:outline-none">
                                    <button type="submit" class="shrink-0 bg-ink px-3 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                                        اعمال
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if($couponError): ?>
                                <p class="mt-2 text-xs text-danger"><?php echo e($couponError); ?></p>
                            <?php endif; ?>
                        </div>

                        <dl class="mt-5 space-y-2.5 border-t border-line pt-5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">جمع کالاها</dt>
                                <dd class="num text-ink"><?php echo e(\App\Support\Money::format($subtotal)); ?></dd>
                            </div>

                            <?php if($discount > 0): ?>
                                <div class="flex justify-between">
                                    <dt class="text-muted">تخفیف</dt>
                                    <dd class="num text-success">− <?php echo e(\App\Support\Money::format($discount)); ?></dd>
                                </div>
                            <?php endif; ?>

                            <div class="flex justify-between border-t border-line pt-2.5">
                                <dt class="font-medium text-ink">مبلغ قابل پرداخت</dt>
                                <dd class="num font-semibold text-ink">
                                    <?php echo e(\App\Support\Money::format(max(0, $subtotal - $discount))); ?>

                                    <span class="text-xs font-normal text-muted">تومان</span>
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-[0.6875rem] leading-relaxed text-muted-light">
                            هزینه ارسال در مرحله پرداخت و بر اساس روش انتخابی محاسبه می‌شود.
                            <?php if($freeThreshold > 0): ?>
                                ارسال برای سفارش‌های بالای <?php echo e(\App\Support\Money::withUnit($freeThreshold)); ?> رایگان است.
                            <?php endif; ?>
                        </p>

                        <a href="<?php echo e(route('checkout.show')); ?>"
                           class="mt-5 block bg-ink px-6 py-3.5 text-center text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ادامه و پرداخت
                        </a>
                    </div>
                </aside>
            </div>
        <?php endif; ?>

        
        <?php if($suggestions->isNotEmpty()): ?>
            <section class="mt-20 border-t border-line pt-14">
                <?php if (isset($component)) { $__componentOriginal755230460fd16c04121658d92fbf99f7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal755230460fd16c04121658d92fbf99f7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.section-heading','data' => ['eyebrow' => 'پیشنهاد','title' => 'شاید بپسندید']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('section-heading'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['eyebrow' => 'پیشنهاد','title' => 'شاید بپسندید']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal755230460fd16c04121658d92fbf99f7)): ?>
<?php $attributes = $__attributesOriginal755230460fd16c04121658d92fbf99f7; ?>
<?php unset($__attributesOriginal755230460fd16c04121658d92fbf99f7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal755230460fd16c04121658d92fbf99f7)): ?>
<?php $component = $__componentOriginal755230460fd16c04121658d92fbf99f7; ?>
<?php unset($__componentOriginal755230460fd16c04121658d92fbf99f7); ?>
<?php endif; ?>
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    <?php $__currentLoopData = $suggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $product]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product)]); ?>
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
            </section>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/cart/index.blade.php ENDPATH**/ ?>