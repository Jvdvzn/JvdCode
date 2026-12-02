<?php $__env->startSection('title', 'داشبورد'); ?>
<?php $__env->startSection('heading', 'داشبورد'); ?>
<?php $__env->startSection('subheading', 'داده‌های ۳۰ روز گذشته'); ?>

<?php $__env->startSection('content'); ?>

    
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php
            $cards = [
                [
                    'label' => 'درآمد',
                    'value' => \App\Support\Money::compact($revenue),
                    'unit' => 'تومان',
                    'change' => $revenueChange,
                    'icon' => 'banknote',
                ],
                [
                    'label' => 'سفارش‌های پرداخت‌شده',
                    'value' => \App\Support\Persian::digits(number_format($orderCount)),
                    'unit' => '',
                    'change' => $orderChange,
                    'icon' => 'package',
                ],
                [
                    'label' => 'میانگین سبد',
                    'value' => \App\Support\Money::compact($averageOrderValue),
                    'unit' => 'تومان',
                    'change' => $aovChange,
                    'icon' => 'trending-up',
                ],
                [
                    'label' => 'مشتریان',
                    'value' => \App\Support\Persian::digits(number_format($customerCount)),
                    'unit' => '',
                    'change' => null,
                    'note' => 'جدید: '.\App\Support\Persian::digits($newCustomers),
                    'icon' => 'users',
                ],
            ];
        ?>

        <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="border border-line bg-paper p-5">
                <div class="flex items-start justify-between">
                    <p class="text-xs text-muted"><?php echo e($card['label']); ?></p>
                    <i data-lucide="<?php echo e($card['icon']); ?>" class="h-4 w-4 text-line-strong"></i>
                </div>

                <p class="num mt-3 text-2xl font-semibold text-ink">
                    <?php echo e($card['value']); ?>

                    <?php if($card['unit']): ?>
                        <span class="text-xs font-normal text-muted"><?php echo e($card['unit']); ?></span>
                    <?php endif; ?>
                </p>

                <?php if($card['change'] !== null): ?>
                    <p class="mt-2 flex items-center gap-1 text-[0.6875rem]
                        <?php echo e($card['change'] >= 0 ? 'text-success' : 'text-danger'); ?>">
                        <i data-lucide="<?php echo e($card['change'] >= 0 ? 'arrow-up-right' : 'arrow-down-right'); ?>" class="h-3 w-3"></i>
                        <span class="num"><?php echo e(\App\Support\Persian::digits(number_format(abs($card['change']), 1))); ?>٪</span>
                        <span class="text-muted">نسبت به دوره قبل</span>
                    </p>
                <?php elseif(! empty($card['note'])): ?>
                    <p class="mt-2 text-[0.6875rem] text-muted"><?php echo e($card['note']); ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    <div class="mt-4 grid gap-4 xl:grid-cols-[1.6fr_1fr]">
        
        <div class="min-w-0 border border-line bg-paper p-5">
            <div class="flex flex-wrap items-center justify-between gap-1">
                <h2 class="text-sm font-semibold text-ink">روند درآمد</h2>
                <span class="text-[0.6875rem] text-muted">۳۰ روز گذشته — تومان</span>
            </div>

            <div class="relative mt-4 h-64 w-full">
                <canvas id="revenueChart" aria-label="نمودار روند درآمد" role="img"></canvas>
            </div>
        </div>

        <div class="min-w-0 border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">وضعیت سفارش‌ها</h2>

            <ul class="mt-4 space-y-2">
                <?php $__currentLoopData = $statusBreakdown; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex items-center justify-between text-xs">
                        <span class="text-muted"><?php echo e($row['label']); ?></span>
                        <span class="num text-ink"><?php echo e(\App\Support\Persian::digits($row['count'])); ?></span>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>

            <?php if($unpaidOrders > 0): ?>
                <p class="mt-4 border-t border-line pt-3 text-[0.6875rem] text-warning">
                    <?php echo e(\App\Support\Persian::digits($unpaidOrders)); ?> سفارش در انتظار پرداخت
                </p>
            <?php endif; ?>

            <?php if($pendingReviews > 0): ?>
                <a href="<?php echo e(route('admin.reviews.index', ['status' => 'pending'])); ?>"
                   class="mt-2 block text-[0.6875rem] text-bronze hover:underline">
                    <?php echo e(\App\Support\Persian::digits($pendingReviews)); ?> نظر در انتظار بررسی
                </a>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        
        <div class="min-w-0 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">سفارش‌های اخیر</h2>
                <a href="<?php echo e(route('admin.orders.index')); ?>" class="text-[0.6875rem] text-bronze hover:underline">همه</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-normal">شماره</th>
                            <th class="px-5 py-2.5 text-start font-normal">مبلغ</th>
                            <th class="px-5 py-2.5 text-start font-normal">وضعیت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-surface">
                                <td class="px-5 py-2.5">
                                    <a href="<?php echo e(route('admin.orders.show', $order)); ?>"
                                       class="num text-ink hover:text-bronze"><?php echo e($order->number); ?></a>
                                </td>
                                <td class="num px-5 py-2.5 text-ink"><?php echo e(\App\Support\Money::format($order->grand_total)); ?></td>
                                <td class="px-5 py-2.5">
                                    <span class="px-2 py-0.5 text-[0.625rem]
                                        class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                            'bg-success-wash text-success' => in_array($order->status->value, ['paid', 'delivered'], true),
                                            'bg-danger-wash text-danger' => in_array($order->status->value, ['cancelled', 'refunded'], true),
                                            'bg-info-wash text-info' => in_array($order->status->value, ['processing', 'shipped'], true),
                                            'bg-warning-wash text-warning' => in_array($order->status->value, ['pending', 'on_hold'], true),
                                        ]); ?>"">
                                        <?php echo e($order->status->label()); ?>

                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="3" class="px-5 py-8 text-center text-muted">سفارشی ثبت نشده است.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        
        <div class="min-w-0 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">پرفروش‌ها</h2>
                <span class="text-[0.6875rem] text-muted">۹۰ روز</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-normal">محصول</th>
                            <th class="px-5 py-2.5 text-start font-normal">تعداد</th>
                            <th class="px-5 py-2.5 text-start font-normal">درآمد</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <?php $__empty_1 = true; $__currentLoopData = $topProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-surface">
                                <td class="px-5 py-2.5 text-ink"><?php echo e($row['name']); ?></td>
                                <td class="num px-5 py-2.5 text-ink"><?php echo e(\App\Support\Persian::digits($row['units'])); ?></td>
                                <td class="num px-5 py-2.5 text-ink"><?php echo e(\App\Support\Money::format($row['revenue'])); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="3" class="px-5 py-8 text-center text-muted">داده‌ای موجود نیست.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    
    <?php if($lowStock->isNotEmpty()): ?>
        <div class="mt-4 border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">موجودی کم</h2>
                <a href="<?php echo e(route('admin.inventory.index', ['low_only' => 1])); ?>" class="text-[0.6875rem] text-bronze hover:underline">
                    مدیریت موجودی
                </a>
            </div>

            <ul class="divide-y divide-line">
                <?php $__currentLoopData = $lowStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex items-center justify-between gap-4 px-5 py-2.5 text-xs">
                        <a href="<?php echo e(route('admin.products.edit', $product)); ?>" class="truncate text-ink hover:text-bronze">
                            <?php echo e($product->name); ?>

                        </a>
                        <span class="num shrink-0 <?php echo e($product->stock <= 0 ? 'text-danger' : 'text-warning'); ?>">
                            <?php echo e(\App\Support\Persian::digits($product->stock)); ?>

                        </span>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <script>
        window.akChartData = <?php echo json_encode($revenueTrend, 15, 512) ?>;
    </script>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/admin-chart.js'); ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>