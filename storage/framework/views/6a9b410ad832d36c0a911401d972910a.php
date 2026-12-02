<?php $__env->startSection('title', 'گزارش فعالیت'); ?>
<?php $__env->startSection('heading', 'گزارش فعالیت'); ?>

<?php $__env->startSection('content'); ?>
    <form method="GET" action="<?php echo e(route('admin.activity.index')); ?>"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div>
            <label for="user" class="block text-[0.6875rem] text-muted">کاربر</label>
            <select id="user" name="user"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($member->id); ?>" <?php if((string) ($filters['user'] ?? '') === (string) $member->id): echo 'selected'; endif; ?>>
                        <?php echo e($member->name); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div class="min-w-40 flex-1">
            <label for="action" class="block text-[0.6875rem] text-muted">نوع فعالیت</label>
            <input id="action" type="text" name="action" value="<?php echo e($filters['action'] ?? ''); ?>"
                   placeholder="مثلاً order.status" dir="ltr"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        <?php if(array_filter($filters ?? [])): ?>
            <a href="<?php echo e(route('admin.activity.index')); ?>" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        <?php endif; ?>
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">زمان</th>
                    <th class="px-4 py-3 text-start font-normal">کاربر</th>
                    <th class="px-4 py-3 text-start font-normal">فعالیت</th>
                    <th class="px-4 py-3 text-start font-normal">موضوع</th>
                    <th class="px-4 py-3 text-start font-normal">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-surface">
                        <td class="num px-4 py-2.5 text-muted">
                            <?php echo e(\App\Support\Persian::digits($log->created_at->format('Y/m/d H:i'))); ?>

                        </td>
                        <td class="px-4 py-2.5 text-ink"><?php echo e($log->user?->name ?? 'سیستم'); ?></td>
                        <td class="num px-4 py-2.5 text-ink" dir="ltr"><?php echo e($log->action); ?></td>
                        <td class="num px-4 py-2.5 text-muted" dir="ltr">
                            <?php if($log->subject_type): ?>
                                <?php echo e(class_basename($log->subject_type)); ?>#<?php echo e($log->subject_id); ?>

                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td class="num px-4 py-2.5 text-muted"><?php echo e($log->ip_address ?? '—'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="px-4 py-12 text-center text-muted">فعالیتی ثبت نشده است.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($logs->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/activity/index.blade.php ENDPATH**/ ?>