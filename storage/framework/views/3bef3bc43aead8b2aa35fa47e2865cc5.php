<?php $__env->startSection('title', 'سفارش‌ها'); ?>
<?php $__env->startSection('heading', 'سفارش‌ها'); ?>
<?php $__env->startSection('subheading', 'مجموع: '.\App\Support\Money::withUnit($totals['sum'])); ?>

<?php $__env->startSection('content'); ?>
    <form method="GET" action="<?php echo e(route('admin.orders.index')); ?>"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-44 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="<?php echo e($filters['q'] ?? ''); ?>"
                   placeholder="شماره سفارش، موبایل یا ایمیل"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(($filters['status'] ?? '') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div>
            <label for="from" class="block text-[0.6875rem] text-muted">از تاریخ</label>
            <input id="from" type="date" name="from" value="<?php echo e($filters['from'] ?? ''); ?>" dir="ltr"
                   class="num mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="to" class="block text-[0.6875rem] text-muted">تا تاریخ</label>
            <input id="to" type="date" name="to" value="<?php echo e($filters['to'] ?? ''); ?>" dir="ltr"
                   class="num mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        <?php if(array_filter($filters ?? [])): ?>
            <a href="<?php echo e(route('admin.orders.index')); ?>" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        <?php endif; ?>
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">شماره</th>
                    <th class="px-4 py-3 text-start font-normal">مشتری</th>
                    <th class="px-4 py-3 text-start font-normal">تاریخ</th>
                    <th class="px-4 py-3 text-start font-normal">اقلام</th>
                    <th class="px-4 py-3 text-start font-normal">مبلغ</th>
                    <th class="px-4 py-3 text-start font-normal">پرداخت</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <a href="<?php echo e(route('admin.orders.show', $order)); ?>"
                               class="num text-ink hover:text-bronze"><?php echo e($order->number); ?></a>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-ink"><?php echo e($order->user?->name ?? 'مهمان'); ?></p>
                            <p class="num mt-0.5 text-[0.625rem] text-muted"><?php echo e($order->phone); ?></p>
                        </td>
                        <td class="num px-4 py-3 text-muted">
                            <?php echo e(\App\Support\Persian::digits($order->created_at->format('Y/m/d'))); ?>

                        </td>
                        <td class="num px-4 py-3 text-ink"><?php echo e(\App\Support\Persian::digits($order->items_count)); ?></td>
                        <td class="num px-4 py-3 text-ink"><?php echo e(\App\Support\Money::format($order->grand_total)); ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($order->payment_status === \App\Enums\PaymentStatus::Paid ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted'); ?>">
                                <?php echo e($order->payment_status->label()); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3">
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
                        <td class="px-4 py-3 text-end">
                            <a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="text-muted hover:text-ink">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="8" class="px-4 py-12 text-center text-muted">سفارشی یافت نشد.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($orders->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>