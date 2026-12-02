<?php $__env->startSection('title', 'نظرات'); ?>
<?php $__env->startSection('heading', 'نظرات محصولات'); ?>

<?php $__env->startSection('content'); ?>
    <form method="GET" action="<?php echo e(route('admin.reviews.index')); ?>"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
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

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>
    </form>

    <div class="mt-4 space-y-3">
        <?php $__empty_1 = true; $__currentLoopData = $reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <article class="border border-line bg-paper p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm text-ink"><?php echo e($review->user?->name ?? 'کاربر'); ?></span>
                            <?php if (isset($component)) { $__componentOriginal077a61d60611f096a94f8e1725d6bb16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal077a61d60611f096a94f8e1725d6bb16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.rating-stars','data' => ['rating' => $review->rating,'size' => 'h-3 w-3']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('rating-stars'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['rating' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($review->rating),'size' => 'h-3 w-3']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $attributes = $__attributesOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $component = $__componentOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__componentOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
                            <span class="px-2 py-0.5 text-[0.625rem]
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                    'bg-success-wash text-success' => $review->status === \App\Enums\ReviewStatus::Approved,
                                    'bg-warning-wash text-warning' => $review->status === \App\Enums\ReviewStatus::Pending,
                                    'bg-danger-wash text-danger' => $review->status === \App\Enums\ReviewStatus::Rejected,
                                ]); ?>"">
                                <?php echo e($review->status->label()); ?>

                            </span>
                        </div>

                        <a href="<?php echo e($review->product?->path() ?? '#'); ?>" target="_blank" rel="noopener"
                           class="mt-2 block text-xs text-bronze hover:underline">
                            <?php echo e($review->product?->name ?? 'محصول حذف‌شده'); ?>

                        </a>
                    </div>

                    <p class="num text-[0.625rem] text-muted">
                        <?php echo e(\App\Support\Persian::digits($review->created_at->format('Y/m/d H:i'))); ?>

                    </p>
                </div>

                <?php if($review->title): ?>
                    <p class="mt-3 text-sm font-medium text-ink"><?php echo e($review->title); ?></p>
                <?php endif; ?>

                <?php if($review->body): ?>
                    <p class="mt-1.5 text-xs leading-6 text-muted"><?php echo e($review->body); ?></p>
                <?php endif; ?>

                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $review)): ?>
                    <form action="<?php echo e(route('admin.reviews.update', $review)); ?>" method="POST"
                          class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-[10rem_1fr_auto]">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>

                        <div>
                            <label for="status-<?php echo e($review->id); ?>" class="block text-[0.6875rem] text-muted">وضعیت</label>
                            <select id="status-<?php echo e($review->id); ?>" name="status"
                                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($value); ?>" <?php if($review->status->value === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>

                        <div>
                            <label for="reply-<?php echo e($review->id); ?>" class="block text-[0.6875rem] text-muted">پاسخ فروشگاه</label>
                            <input id="reply-<?php echo e($review->id); ?>" type="text" name="admin_reply"
                                   value="<?php echo e($review->admin_reply); ?>"
                                   class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>

                        <button type="submit" class="self-end bg-ink px-4 py-1.5 text-xs text-ivory">
                            ذخیره
                        </button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="border border-line bg-paper px-5 py-12 text-center text-muted">نظری ثبت نشده است.</div>
        <?php endif; ?>
    </div>

    <div class="mt-4"><?php echo e($reviews->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/reviews/index.blade.php ENDPATH**/ ?>