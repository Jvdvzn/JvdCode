<?php $__env->startSection('title', 'مدیریت سئو'); ?>
<?php $__env->startSection('heading', 'مدیریت سئو'); ?>
<?php $__env->startSection('subheading', 'وضعیت عنوان، توضیح، کنونیکال و ایندکس تمام صفحات عمومی'); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('status')): ?>
        <div class="mb-4 border border-success/30 bg-success-wash px-4 py-3 text-sm text-success"><?php echo e(session('status')); ?></div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="mb-4 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            <ul class="space-y-1"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
        </div>
    <?php endif; ?>

    <div class="mb-4 grid gap-4 xl:grid-cols-[1fr_20rem]">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', \App\Models\SeoEntry::class)): ?>
            <form action="<?php echo e(route('admin.seo.settings.update')); ?>" method="POST" class="border border-line bg-paper p-5">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <h2 class="text-sm font-semibold text-ink">تنظیمات هوش مصنوعی و خزنده‌ها</h2>

                <label class="mt-3 block">
                    <span class="text-[0.6875rem] text-muted">توضیح برند (برای Organization و llms.txt)</span>
                    <textarea name="brand_description" rows="2" maxlength="1000"
                              class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"
                              placeholder="AK_optic فروشگاه اینترنتی عینک طبی و آفتابی است…"><?php echo e(old('brand_description', $brandDescription)); ?></textarea>
                </label>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">نشانی لوگو (اختیاری)</span>
                        <input type="url" name="store_logo" dir="ltr" maxlength="500" value="<?php echo e(old('store_logo', $storeLogo)); ?>"
                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-3 text-xs focus:border-ink focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">سیاست خزنده‌های هوش مصنوعی</span>
                        <select name="ai_crawler_policy" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <option value="allow_all" <?php if(old('ai_crawler_policy', $crawlerPolicy) === 'allow_all'): echo 'selected'; endif; ?>>همه مجاز (رفتار قبلی)</option>
                            <option value="search_only" <?php if(old('ai_crawler_policy', $crawlerPolicy) === 'search_only'): echo 'selected'; endif; ?>>فقط جست‌وجو/پاسخ؛ آموزش مسدود</option>
                            <option value="block_ai" <?php if(old('ai_crawler_policy', $crawlerPolicy) === 'block_ai'): echo 'selected'; endif; ?>>مسدودکردن همه خزنده‌های AI</option>
                        </select>
                    </label>
                </div>

                <label class="mt-3 flex items-center gap-2 text-[0.6875rem] text-muted">
                    <input type="hidden" name="llms_enabled" value="0">
                    <input type="checkbox" name="llms_enabled" value="1" <?php if(old('llms_enabled', $llmsEnabled)): echo 'checked'; endif; ?>
                           class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                    انتشار <span class="num">/llms.txt</span> و <span class="num">/llms-full.txt</span>
                </label>

                <button type="submit" class="mt-4 bg-ink px-4 py-2.5 text-[0.6875rem] text-paper hover:bg-ink-soft">
                    ذخیره تنظیمات
                </button>
            </form>
        <?php endif; ?>

        <aside class="border border-line bg-paper p-5">
            <p class="text-[0.6875rem] text-muted">آمادگی سئوی هوش مصنوعی</p>
            <p class="num mt-1 text-3xl font-semibold <?php echo e($aiScore >= 65 ? 'text-success' : ($aiScore >= 40 ? 'text-bronze' : 'text-danger')); ?>">
                <?php echo e(\App\Support\Persian::digits($aiScore)); ?>٪
            </p>
            <p class="mt-1 text-[0.625rem] leading-5 text-muted">شاخص داخلی و اکتشافی؛ رتبه یا ارجاع واقعی نیست.</p>

            <a href="<?php echo e(route('admin.seo.readiness')); ?>" class="mt-3 inline-block bg-ink px-4 py-2 text-[0.6875rem] text-ivory hover:bg-ink-soft">
                مشاهده گزارش آمادگی
            </a>

            <p class="mt-3 border-t border-line pt-3 text-[0.625rem] leading-5 text-muted">
                آخرین خزش لینک:
                <?php echo e(is_array($linkReport) ? \App\Support\Persian::digits((string) ($linkReport['visited'] ?? 0)).' صفحه' : 'انجام نشده'); ?>

            </p>
        </aside>
    </div>

    <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-5">
        <div class="border border-line bg-paper p-4">
            <p class="text-[0.625rem] text-muted">کل صفحات</p>
            <p class="num mt-1 text-xl font-semibold text-ink"><?php echo e(\App\Support\Persian::digits($summary['total'])); ?></p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="text-[0.625rem] text-muted">بدون مشکل</p>
            <p class="num mt-1 text-xl font-semibold text-success"><?php echo e(\App\Support\Persian::digits($summary['ok'])); ?></p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="text-[0.625rem] text-muted">هشدار</p>
            <p class="num mt-1 text-xl font-semibold text-bronze"><?php echo e(\App\Support\Persian::digits($summary['warning'])); ?></p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="text-[0.625rem] text-muted">خطا (خالی یا تکراری)</p>
            <p class="num mt-1 text-xl font-semibold text-danger"><?php echo e(\App\Support\Persian::digits($summary['error'])); ?></p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="text-[0.625rem] text-muted">noindex / بازنویسی دستی</p>
            <p class="num mt-1 text-xl font-semibold text-ink">
                <?php echo e(\App\Support\Persian::digits($summary['noindex'])); ?> / <?php echo e(\App\Support\Persian::digits($summary['overrides'])); ?>

            </p>
        </div>
    </div>

    <div class="mt-4 flex flex-col gap-3 border border-line bg-paper p-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-1">
            <?php
                $tabs = [
                    '' => 'همه',
                    'error' => 'خطا',
                    'warning' => 'هشدار',
                    'ok' => 'سالم',
                    'noindex' => 'noindex',
                    'overridden' => 'بازنویسی‌شده',
                ];
            ?>

            <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('admin.seo.index', array_filter(['status' => $value, 'q' => $search ?: null]))); ?>"
                   class="px-3 py-1.5 text-[0.6875rem] transition-colors <?php echo e($status === $value ? 'bg-ink text-ivory' : 'text-muted hover:bg-surface hover:text-ink'); ?>">
                    <?php echo e($label); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <form method="GET" action="<?php echo e(route('admin.seo.index')); ?>" class="flex items-center gap-2">
            <?php if($status !== ''): ?>
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?php echo e($search); ?>" placeholder="جست‌وجوی صفحه…"
                   class="h-8 w-48 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
            <button type="submit" class="h-8 bg-ink px-3 text-[0.6875rem] text-ivory">جست‌وجو</button>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">صفحه</th>
                    <th class="px-4 py-3 text-start font-normal">عنوان سئو</th>
                    <th class="px-4 py-3 text-start font-normal">robots</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="align-top hover:bg-surface">
                        <td class="px-4 py-3">
                            <p class="text-ink"><?php echo e($row['label']); ?></p>
                            <p class="text-[0.625rem] text-muted"><?php echo e($row['type']); ?></p>
                            <p class="num mt-0.5 max-w-64 truncate text-[0.625rem] text-muted-light" dir="ltr" title="<?php echo e($row['url']); ?>"><?php echo e($row['url']); ?></p>
                            <?php if($row['overridden']): ?>
                                <span class="mt-1 inline-block bg-ivory-deep px-1.5 py-0.5 text-[0.5625rem] text-ink">بازنویسی دستی</span>
                            <?php endif; ?>
                        </td>
                        <td class="max-w-80 px-4 py-3">
                            <p class="line-clamp-2 text-ink"><?php echo e($row['title'] !== '' ? $row['title'] : '—'); ?></p>
                            <p class="num mt-0.5 text-[0.5625rem] text-muted"><?php echo e(\App\Support\Persian::digits(mb_strlen($row['title']))); ?> کاراکتر</p>
                            <p class="mt-1 line-clamp-2 text-[0.625rem] text-muted"><?php echo e($row['description'] !== '' ? $row['description'] : 'توضیح متا ندارد'); ?></p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($row['robots_index'] ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted'); ?>">
                                <?php echo e($row['robots']); ?>

                            </span>
                        </td>
                        <td class="max-w-72 px-4 py-3">
                            <?php if($row['status'] === 'ok'): ?>
                                <span class="px-2 py-0.5 text-[0.625rem] bg-success-wash text-success">سالم</span>
                            <?php else: ?>
                                <ul class="space-y-1">
                                    <?php $__currentLoopData = $row['issues']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $issue): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li class="text-[0.625rem] <?php echo e($issue['level'] === 'error' ? 'text-danger' : 'text-bronze'); ?>">
                                            <?php echo e($issue['message']); ?>

                                        </li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-end">
                            <a href="<?php echo e(route('admin.seo.edit', $row['key'])); ?>" class="inline-flex items-center gap-1 text-muted hover:text-ink" title="ویرایش سئو">
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                ویرایش
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="px-4 py-12 text-center text-muted">صفحه‌ای با این فیلتر پیدا نشد.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/seo/index.blade.php ENDPATH**/ ?>