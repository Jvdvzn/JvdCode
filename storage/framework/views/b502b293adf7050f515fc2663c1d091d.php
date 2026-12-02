<?php $__env->startSection('title', 'نوشته‌ها'); ?>
<?php $__env->startSection('heading', 'نوشته‌های مجله'); ?>

<?php $__env->startSection('actions'); ?>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Article::class)): ?>
        <a href="<?php echo e(route('admin.articles.create')); ?>"
           class="bg-ink px-3 py-2 text-[0.6875rem] text-ivory hover:bg-ink-soft">
            نوشته جدید
        </a>
    <?php endif; ?>
    <a href="<?php echo e(route('admin.article-categories.index')); ?>"
       class="border border-line-strong px-3 py-2 text-[0.6875rem] text-muted hover:border-ink hover:text-ink">
        دسته‌بندی‌ها
    </a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="flex flex-col gap-3 border border-line bg-paper p-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-1">
            <?php
                $tabs = [
                    '' => ['label' => 'همه', 'count' => $counts['all']],
                    'published' => ['label' => 'منتشرشده', 'count' => $counts['published']],
                    'scheduled' => ['label' => 'زمان‌بندی‌شده', 'count' => $counts['scheduled']],
                    'draft' => ['label' => 'پیش‌نویس', 'count' => $counts['draft']],
                ];
            ?>

            <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('admin.articles.index', array_filter(['status' => $value, 'category' => $categoryId ?: null, 'q' => $term ?: null]))); ?>"
                   class="px-3 py-1.5 text-[0.6875rem] transition-colors <?php echo e($status === $value ? 'bg-ink text-ivory' : 'text-muted hover:bg-surface hover:text-ink'); ?>">
                    <?php echo e($tab['label']); ?>

                    <span class="num ms-1 text-[0.625rem] opacity-70"><?php echo e(\App\Support\Persian::digits($tab['count'])); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <form method="GET" action="<?php echo e(route('admin.articles.index')); ?>" class="flex flex-wrap items-center gap-2">
            <?php if($status !== ''): ?>
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
            <?php endif; ?>

            <select name="category" class="h-8 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه دسته‌ها</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($category->id); ?>" <?php if($categoryId === $category->id): echo 'selected'; endif; ?>><?php echo e($category->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            <input type="search" name="q" value="<?php echo e($term); ?>" placeholder="عنوان…"
                   class="h-8 w-40 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
            <button type="submit" class="h-8 bg-ink px-3 text-[0.6875rem] text-ivory">فیلتر</button>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">عنوان</th>
                    <th class="px-4 py-3 text-start font-normal">دسته</th>
                    <th class="px-4 py-3 text-start font-normal">نویسنده</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-start font-normal">بازدید</th>
                    <th class="px-4 py-3 text-start font-normal">تاریخ</th>
                    <th class="px-4 py-3 text-end font-normal">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php $__empty_1 = true; $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $article): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="align-top hover:bg-surface">
                        <td class="max-w-96 px-4 py-3">
                            <p class="text-ink"><?php echo e($article->title); ?></p>
                            <p class="num mt-0.5 truncate text-[0.625rem] text-muted" dir="ltr">/blog/<?php echo e($article->slug); ?></p>
                        </td>
                        <td class="px-4 py-3 text-muted"><?php echo e($article->category?->name ?? '—'); ?></td>
                        <td class="px-4 py-3 text-muted"><?php echo e($article->author?->name ?? '—'); ?></td>
                        <td class="px-4 py-3">
                            <?php
                                $chip = match (true) {
                                    $article->isScheduled() => 'bg-bronze-wash text-bronze',
                                    $article->isPublished() => 'bg-success-wash text-success',
                                    default => 'bg-ivory-deep text-muted',
                                };
                            ?>
                            <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($chip); ?>"><?php echo e($article->statusLabel()); ?></span>
                        </td>
                        <td class="num px-4 py-3 text-muted"><?php echo e(\App\Support\Persian::digits($article->view_count)); ?></td>
                        <td class="num px-4 py-3 text-muted">
                            <?php echo e($article->published_at !== null ? \App\Support\Persian::digits($article->published_at->format('Y/m/d')) : '—'); ?>

                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $article)): ?>
                                    <a href="<?php echo e(route('admin.articles.edit', $article)); ?>" class="text-muted hover:text-ink" title="ویرایش">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <a href="<?php echo e(route('admin.articles.preview', $article)); ?>" target="_blank" rel="noopener"
                                       class="text-muted hover:text-ink" title="پیش‌نمایش">
                                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                    </a>

                                    <form action="<?php echo e(route('admin.articles.toggle', $article)); ?>" method="POST">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="text-muted hover:text-ink" title="<?php echo e($article->isPublished() ? 'خروج از انتشار' : 'انتشار'); ?>">
                                            <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $article)): ?>
                                    <form action="<?php echo e(route('admin.articles.destroy', $article)); ?>" method="POST"
                                          onsubmit="return confirm('این نوشته حذف شود؟')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7" class="px-4 py-12 text-center text-muted">نوشته‌ای با این فیلتر پیدا نشد.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        <?php echo e($articles->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/articles/index.blade.php ENDPATH**/ ?>