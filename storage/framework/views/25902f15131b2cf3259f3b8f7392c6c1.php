<?php $__env->startSection('title', 'دسته‌بندی مجله'); ?>
<?php $__env->startSection('heading', 'دسته‌بندی‌های مجله'); ?>

<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.articles.index')); ?>" class="text-[0.6875rem] text-muted hover:text-ink">بازگشت به نوشته‌ها</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">نام</th>
                        <th class="px-4 py-3 text-start font-normal">والد</th>
                        <th class="px-4 py-3 text-start font-normal">نوشته‌ها</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-end font-normal">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="align-top hover:bg-surface">
                            <td class="px-4 py-3">
                                <p class="text-ink"><?php echo e($category->name); ?></p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">/blog/category/<?php echo e($category->slug); ?></p>
                            </td>
                            <td class="px-4 py-3 text-muted"><?php echo e($category->parent?->name ?? '—'); ?></td>
                            <td class="num px-4 py-3 text-muted"><?php echo e(\App\Support\Persian::digits($category->articles_count)); ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($category->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted'); ?>">
                                    <?php echo e($category->is_active ? 'فعال' : 'غیرفعال'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $category)): ?>
                                        <a href="#category-<?php echo e($category->id); ?>" class="text-muted hover:text-ink" title="ویرایش">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $category)): ?>
                                        <form action="<?php echo e(route('admin.article-categories.destroy', $category)); ?>" method="POST"
                                              onsubmit="return confirm('این دسته‌بندی حذف شود؟')">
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

                        <tr id="category-<?php echo e($category->id); ?>" class="hidden bg-surface">
                            <td colspan="5" class="px-4 py-4">
                                <form action="<?php echo e(route('admin.article-categories.update', $category)); ?>" method="POST" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>

                                    <label class="block text-[0.6875rem] text-muted">
                                        نام
                                        <input type="text" name="name" value="<?php echo e($category->name); ?>" required
                                               class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        نشانی
                                        <input type="text" name="slug" dir="ltr" value="<?php echo e($category->slug); ?>"
                                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        والد
                                        <select name="parent_id" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                            <option value="">بدون والد</option>
                                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php if($option->id === $category->id) continue; ?>
                                                <option value="<?php echo e($option->id); ?>" <?php if($category->parent_id === $option->id): echo 'selected'; endif; ?>><?php echo e($option->name); ?></option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        ترتیب
                                        <input type="number" name="position" min="0" dir="ltr" value="<?php echo e($category->position); ?>"
                                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="flex items-center gap-2 text-[0.6875rem] text-muted">
                                        <input type="checkbox" name="is_active" value="1" <?php if($category->is_active): echo 'checked'; endif; ?>
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                        فعال
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted sm:col-span-2 lg:col-span-3">
                                        توضیح (برای معرفی دسته و توضیح متا)
                                        <textarea name="description" rows="2"
                                                  class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 text-ink focus:border-ink focus:outline-none"><?php echo e($category->description); ?></textarea>
                                    </label>

                                    <button type="submit" class="bg-ink px-3 py-1.5 text-xs text-ivory sm:col-span-2 lg:col-span-3 lg:justify-self-start">
                                        ذخیره
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="px-4 py-12 text-center text-muted">دسته‌بندی‌ای ثبت نشده است.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\ArticleCategory::class)): ?>
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">دسته‌بندی جدید</h2>

                <form action="<?php echo e(route('admin.article-categories.store')); ?>" method="POST" class="mt-4 space-y-3">
                    <?php echo csrf_field(); ?>

                    <label class="block">
                        <span class="text-xs text-muted">نام</span>
                        <input type="text" name="name" required
                               class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-sm focus:border-ink focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">والد (اختیاری)</span>
                        <select name="parent_id" class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون والد</option>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($option->id); ?>"><?php echo e($option->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">توضیح</span>
                        <textarea name="description" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">ترتیب</span>
                        <input type="number" name="position" value="0" min="0" dir="ltr"
                               class="num mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-sm focus:border-ink focus:outline-none">
                    </label>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_active" value="1" checked
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        فعال
                    </label>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                        ایجاد
                    </button>
                </form>
            </aside>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/article-categories/index.blade.php ENDPATH**/ ?>