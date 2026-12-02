<?php $__env->startSection('title', 'سوالات متداول'); ?>
<?php $__env->startSection('heading', 'سوالات متداول'); ?>
<?php $__env->startSection('subheading', 'پرسش و پاسخ واقعی برای برگه‌ها، محصولات، دسته‌بندی‌ها و مقالات'); ?>

<?php
    $targetLabel = function ($faq): string {
        if ($faq->faqable_type === null) {
            return 'صفحه اصلی: سوالات عمومی';
        }

        $name = $faq->faqable?->title ?? $faq->faqable?->name ?? '—';
        $type = match ($faq->faqable_type) {
            \App\Models\Page::class => 'برگه',
            \App\Models\Product::class => 'محصول',
            \App\Models\Category::class => 'دسته‌بندی',
            \App\Models\Article::class => 'مقاله',
            default => 'نامشخص',
        };

        return $type.': '.$name;
    };
?>

<?php $__env->startSection('content'); ?>
    <div class="grid gap-4 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-3">
            <form method="GET" action="<?php echo e(route('admin.faqs.index')); ?>" class="flex items-center gap-2 border border-line bg-paper p-3">
                <input type="search" name="q" value="<?php echo e($term); ?>" placeholder="جست‌وجو در پرسش یا پاسخ…"
                       class="h-8 min-w-0 flex-1 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                <button type="submit" class="h-8 bg-ink px-3 text-[0.6875rem] text-ivory">جست‌وجو</button>
            </form>

            <div class="overflow-x-auto border border-line bg-paper">
                <table class="w-full text-xs">
                    <thead class="border-b border-line text-muted">
                        <tr>
                            <th class="px-4 py-3 text-start font-normal">پرسش</th>
                            <th class="px-4 py-3 text-start font-normal">مقصد</th>
                            <th class="px-4 py-3 text-start font-normal">ترتیب</th>
                            <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                            <th class="px-4 py-3 text-end font-normal">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <?php $__empty_1 = true; $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="align-top hover:bg-surface">
                                <td class="max-w-96 px-4 py-3">
                                    <p class="text-ink"><?php echo e($faq->question); ?></p>
                                    <p class="mt-0.5 line-clamp-2 text-[0.625rem] leading-5 text-muted"><?php echo e($faq->answer); ?></p>
                                </td>
                                <td class="px-4 py-3 text-muted"><?php echo e($targetLabel($faq)); ?></td>
                                <td class="num px-4 py-3 text-muted"><?php echo e(\App\Support\Persian::digits($faq->position)); ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($faq->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted'); ?>">
                                        <?php echo e($faq->is_active ? 'فعال' : 'غیرفعال'); ?>

                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $faq)): ?>
                                            <a href="#faq-<?php echo e($faq->id); ?>" class="text-muted hover:text-ink" title="ویرایش">
                                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $faq)): ?>
                                            <form action="<?php echo e(route('admin.faqs.destroy', $faq)); ?>" method="POST"
                                                  onsubmit="return confirm('این سوال حذف شود؟')">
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

                            <tr id="faq-<?php echo e($faq->id); ?>" class="hidden bg-surface">
                                <td colspan="5" class="px-4 py-4">
                                    <form action="<?php echo e(route('admin.faqs.update', $faq)); ?>" method="POST" class="grid gap-3 sm:grid-cols-2">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>

                                        <label class="block text-[0.6875rem] text-muted sm:col-span-2">
                                            مقصد
                                            <select name="target" required class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                                <?php
                                                    $currentType = match ($faq->faqable_type) {
                                                        \App\Models\Page::class => 'page',
                                                        \App\Models\Product::class => 'product',
                                                        \App\Models\Category::class => 'category',
                                                        \App\Models\Article::class => 'article',
                                                        default => null,
                                                    };
                                                    $current = $faq->faqable_type === null ? 'home' : ($currentType ? $currentType.':'.$faq->faqable_id : '');
                                                ?>
                                                <?php $__currentLoopData = $targets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <optgroup label="<?php echo e($group['label']); ?>">
                                                        <?php $__currentLoopData = $group['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                            <option value="<?php echo e($option['value']); ?>" <?php if($current === $option['value']): echo 'selected'; endif; ?>><?php echo e($option['label']); ?></option>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                    </optgroup>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </label>

                                        <label class="block text-[0.6875rem] text-muted sm:col-span-2">
                                            پرسش
                                            <input type="text" name="question" required maxlength="255" value="<?php echo e($faq->question); ?>"
                                                   class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                        </label>

                                        <label class="block text-[0.6875rem] text-muted sm:col-span-2">
                                            پاسخ
                                            <textarea name="answer" required rows="3" maxlength="2000"
                                                      class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none"><?php echo e($faq->answer); ?></textarea>
                                        </label>

                                        <label class="block text-[0.6875rem] text-muted">
                                            ترتیب
                                            <input type="number" name="position" min="0" max="999" dir="ltr" value="<?php echo e($faq->position); ?>"
                                                   class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                        </label>

                                        <label class="flex items-center gap-2 text-[0.6875rem] text-muted">
                                            <input type="checkbox" name="is_active" value="1" <?php if($faq->is_active): echo 'checked'; endif; ?>
                                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                            فعال
                                        </label>

                                        <button type="submit" class="bg-ink px-3 py-1.5 text-xs text-ivory sm:col-span-2 sm:justify-self-start">
                                            ذخیره
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="px-4 py-12 text-center text-muted">سوالی ثبت نشده است.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div><?php echo e($faqs->links()); ?></div>
        </div>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Faq::class)): ?>
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">سوال جدید</h2>
                <p class="mt-1 text-[0.625rem] leading-5 text-muted">فقط پرسش‌هایی را ثبت کنید که پاسخشان واقعی و قابل مشاهده است؛ Schema FAQ از همین داده‌ها ساخته می‌شود.</p>

                <form action="<?php echo e(route('admin.faqs.store')); ?>" method="POST" class="mt-4 space-y-3">
                    <?php echo csrf_field(); ?>

                    <label class="block">
                        <span class="text-xs text-muted">مقصد</span>
                        <select name="target" required class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-2 text-sm focus:border-ink focus:outline-none">
                            <?php $__currentLoopData = $targets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <optgroup label="<?php echo e($group['label']); ?>">
                                    <?php $__currentLoopData = $group['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($option['value']); ?>"><?php echo e($option['label']); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </optgroup>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">پرسش</span>
                        <input type="text" name="question" required maxlength="255"
                               class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-sm focus:border-ink focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">پاسخ</span>
                        <textarea name="answer" required rows="4" maxlength="2000"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">ترتیب</span>
                        <input type="number" name="position" value="0" min="0" max="999" dir="ltr"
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

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/faqs/index.blade.php ENDPATH**/ ?>