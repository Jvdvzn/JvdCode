<?php
    $accountNav = [
        ['route' => 'account.profile', 'label' => 'اطلاعات حساب', 'icon' => 'user'],
        ['route' => 'account.orders', 'label' => 'سفارش‌های من', 'icon' => 'package'],
        ['route' => 'account.addresses', 'label' => 'آدرس‌ها', 'icon' => 'map-pin'],
        ['route' => 'account.reviews', 'label' => 'نظرات من', 'icon' => 'message-square'],
        ['route' => 'account.recently-viewed', 'label' => 'بازدیدهای اخیر', 'icon' => 'history'],
        ['route' => 'wishlist.index', 'label' => 'علاقه‌مندی‌ها', 'icon' => 'heart'],
    ];
?>

<?php $__env->startSection('content'); ?>
    <div class="container-shop py-12">
        <div class="grid gap-10 lg:grid-cols-[15rem_1fr]">

            <aside>
                <div class="border border-line bg-paper p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center bg-ivory-deep text-sm font-semibold text-ink">
                            <?php echo e(auth()->user()->initials()); ?>

                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-ink"><?php echo e(auth()->user()->name); ?></p>
                            <p class="num truncate text-[0.6875rem] text-muted"><?php echo e(auth()->user()->email); ?></p>
                        </div>
                    </div>
                </div>

                <nav class="mt-4 border border-line bg-paper" aria-label="حساب کاربری">
                    
                    <ul class="flex gap-1 overflow-x-auto p-2 lg:block lg:divide-y lg:divide-line lg:p-0">
                        <?php $__currentLoopData = $accountNav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="shrink-0 lg:shrink">
                                <a href="<?php echo e(route($item['route'])); ?>"
                                   class="flex min-h-11 items-center gap-2 whitespace-nowrap px-3 py-2.5 text-sm transition-colors lg:gap-3 lg:px-5 lg:py-3
                                          <?php if(request()->routeIs($item['route'])): ?>
                                              bg-ivory-deep font-medium text-ink
                                          <?php else: ?>
                                              text-muted hover:bg-surface hover:text-ink
                                          <?php endif; ?>">
                                    <i data-lucide="<?php echo e($item['icon']); ?>" class="h-4 w-4 shrink-0"></i>
                                    <?php echo e($item['label']); ?>

                                </a>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </nav>

                <form action="<?php echo e(route('logout')); ?>" method="POST" class="mt-4">
                    <?php echo csrf_field(); ?>
                    <button type="submit"
                            class="flex w-full items-center gap-3 border border-line bg-paper px-5 py-3 text-sm text-muted transition-colors hover:bg-surface hover:text-danger">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                        خروج از حساب
                    </button>
                </form>
            </aside>

            <div>
                <?php echo $__env->yieldContent('account'); ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/layouts/account.blade.php ENDPATH**/ ?>