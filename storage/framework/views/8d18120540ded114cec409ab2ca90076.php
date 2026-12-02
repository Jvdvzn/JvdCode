<?php $__env->startSection('title', 'محتوای صفحه اصلی'); ?>
<?php $__env->startSection('heading', 'محتوای صفحه اصلی'); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-4">

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">نوار اعلان</h2>
            <p class="mt-1 text-[0.625rem] text-muted-light">اولین مورد فعال در بالای همه صفحات نمایش داده می‌شود.</p>

            <form action="<?php echo e(route('admin.content.announcements')); ?>" method="POST" class="mt-4">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="space-y-2">
                    <?php $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="grid items-center gap-2 sm:grid-cols-[1fr_6rem_auto]">
                            <input type="hidden" name="messages[<?php echo e($loop->index); ?>][id]" value="<?php echo e($message->id); ?>">
                            <input type="text" name="messages[<?php echo e($loop->index); ?>][text]" value="<?php echo e($message->text); ?>" required
                                   class="border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                            <input type="number" name="messages[<?php echo e($loop->index); ?>][position]" value="<?php echo e($message->position); ?>"
                                   min="0" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                            <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                                <input type="checkbox" name="messages[<?php echo e($loop->index); ?>][is_active]" value="1"
                                       <?php if($message->is_active): echo 'checked'; endif; ?>
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فعال
                            </label>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره
                </button>
            </form>
        </section>

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">بنرها</h2>

            <form action="<?php echo e(route('admin.content.banners')); ?>" method="POST" class="mt-4">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="space-y-3">
                    <?php $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="border border-line p-3">
                            <input type="hidden" name="banners[<?php echo e($loop->index); ?>][id]" value="<?php echo e($banner->id); ?>">

                            <div class="grid gap-2 sm:grid-cols-4">
                                <div>
                                    <label class="block text-[0.625rem] text-muted">کلید</label>
                                    <p class="num mt-1 text-[0.6875rem] text-ink" dir="ltr"><?php echo e($banner->key); ?></p>
                                </div>

                                <div>
                                    <label for="banner-title-<?php echo e($banner->id); ?>" class="block text-[0.625rem] text-muted">عنوان</label>
                                    <input id="banner-title-<?php echo e($banner->id); ?>" type="text"
                                           name="banners[<?php echo e($loop->index); ?>][title]" value="<?php echo e($banner->title); ?>"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div>
                                    <label for="banner-sub-<?php echo e($banner->id); ?>" class="block text-[0.625rem] text-muted">زیرعنوان</label>
                                    <input id="banner-sub-<?php echo e($banner->id); ?>" type="text"
                                           name="banners[<?php echo e($loop->index); ?>][subtitle]" value="<?php echo e($banner->subtitle); ?>"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div>
                                    <label for="banner-cta-<?php echo e($banner->id); ?>" class="block text-[0.625rem] text-muted">متن دکمه</label>
                                    <input id="banner-cta-<?php echo e($banner->id); ?>" type="text"
                                           name="banners[<?php echo e($loop->index); ?>][cta_label]" value="<?php echo e($banner->cta_label); ?>"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="banner-link-<?php echo e($banner->id); ?>" class="block text-[0.625rem] text-muted">لینک</label>
                                    <input id="banner-link-<?php echo e($banner->id); ?>" type="text" dir="ltr"
                                           name="banners[<?php echo e($loop->index); ?>][link]" value="<?php echo e($banner->link); ?>"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <label class="flex items-end gap-1.5 pb-1.5 text-[0.6875rem] text-muted">
                                    <input type="checkbox" name="banners[<?php echo e($loop->index); ?>][is_active]" value="1"
                                           <?php if($banner->is_active): echo 'checked'; endif; ?>
                                           class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                    فعال
                                </label>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره بنرها
                </button>
            </form>
        </section>

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">بخش‌های صفحه اصلی</h2>
            <p class="mt-1 text-[0.625rem] text-muted-light">ترتیب نمایش با عدد کنترل می‌شود؛ بخش غیرفعال حذف نمی‌شود.</p>

            <form action="<?php echo e(route('admin.content.sections')); ?>" method="POST" class="mt-4">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="border-b border-line text-muted">
                            <tr>
                                <th class="py-2 text-start font-normal">کلید</th>
                                <th class="py-2 text-start font-normal">عنوان</th>
                                <th class="py-2 text-start font-normal">زیرعنوان</th>
                                <th class="py-2 text-start font-normal">ترتیب</th>
                                <th class="py-2 text-start font-normal">فعال</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <?php $__currentLoopData = $sections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="py-2">
                                        <input type="hidden" name="sections[<?php echo e($loop->index); ?>][id]" value="<?php echo e($section->id); ?>">
                                        <span class="num text-[0.625rem] text-muted" dir="ltr"><?php echo e($section->key); ?></span>
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="text" name="sections[<?php echo e($loop->index); ?>][title]" value="<?php echo e($section->title); ?>"
                                               class="w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="text" name="sections[<?php echo e($loop->index); ?>][subtitle]" value="<?php echo e($section->subtitle); ?>"
                                               class="w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="number" name="sections[<?php echo e($loop->index); ?>][position]"
                                               value="<?php echo e($section->position); ?>" min="0" dir="ltr"
                                               class="num w-16 border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2">
                                        <input type="checkbox" name="sections[<?php echo e($loop->index); ?>][is_active]" value="1"
                                               <?php if($section->is_active): echo 'checked'; endif; ?>
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره بخش‌ها
                </button>
            </form>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/content/index.blade.php ENDPATH**/ ?>