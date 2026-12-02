<?php $__env->startSection('title', 'تنظیمات'); ?>
<?php $__env->startSection('heading', 'تنظیمات فروشگاه'); ?>

<?php $__env->startSection('content'); ?>
    <form action="<?php echo e(route('admin.settings.update')); ?>" method="POST" class="space-y-4">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">هویت فروشگاه</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="store_name" class="block text-xs text-muted">نام فروشگاه</label>
                    <input id="store_name" type="text" name="store_name" required
                           value="<?php echo e(old('store_name', $settings['store_name'] ?? config('app.name'))); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    <?php $__errorArgs = ['store_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label for="store_tagline" class="block text-xs text-muted">شعار</label>
                    <input id="store_tagline" type="text" name="store_tagline"
                           value="<?php echo e(old('store_tagline', $settings['store_tagline'] ?? '')); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>

                <div>
                    <label for="store_phone" class="block text-xs text-muted">تلفن</label>
                    <input id="store_phone" type="text" name="store_phone" dir="ltr"
                           value="<?php echo e(old('store_phone', $settings['store_phone'] ?? '')); ?>"
                           class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>

                <div>
                    <label for="store_email" class="block text-xs text-muted">ایمیل</label>
                    <input id="store_email" type="email" name="store_email" dir="ltr"
                           value="<?php echo e(old('store_email', $settings['store_email'] ?? '')); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    <?php $__errorArgs = ['store_email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="sm:col-span-2">
                    <label for="store_address" class="block text-xs text-muted">نشانی</label>
                    <input id="store_address" type="text" name="store_address"
                           value="<?php echo e(old('store_address', $settings['store_address'] ?? '')); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>

                <div>
                    <label for="store_instagram" class="block text-xs text-muted">لینک اینستاگرام</label>
                    <input id="store_instagram" type="url" name="store_instagram" dir="ltr"
                           value="<?php echo e(old('store_instagram', $settings['store_instagram'] ?? '')); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>

                <div>
                    <label for="store_whatsapp" class="block text-xs text-muted">واتس‌اپ</label>
                    <input id="store_whatsapp" type="text" name="store_whatsapp" dir="ltr"
                           value="<?php echo e(old('store_whatsapp', $settings['store_whatsapp'] ?? '')); ?>"
                           class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="footer_note" class="block text-xs text-muted">متن پایین صفحه</label>
                    <input id="footer_note" type="text" name="footer_note"
                           value="<?php echo e(old('footer_note', $settings['footer_note'] ?? '')); ?>"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                </div>
            </div>
        </section>

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">ارسال</h2>

            <div class="mt-4">
                <label for="shipping_free_threshold" class="block text-xs text-muted">آستانه ارسال رایگان (تومان)</label>
                <input id="shipping_free_threshold" type="number" name="shipping_free_threshold" min="0" dir="ltr"
                       value="<?php echo e(old('shipping_free_threshold', $freeThreshold)); ?>"
                       class="num mt-1.5 w-full max-w-xs border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
            </div>

            <div class="mt-5 space-y-2">
                <?php $__currentLoopData = $shippingMethods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="grid items-center gap-2 border border-line p-3 sm:grid-cols-[6rem_1fr_1fr_auto]">
                        <span class="num text-[0.6875rem] text-muted" dir="ltr"><?php echo e($key); ?></span>

                        <input type="text" name="shipping_methods[<?php echo e($key); ?>][label]"
                               value="<?php echo e($method['label']); ?>" placeholder="عنوان"
                               class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                        <input type="number" name="shipping_methods[<?php echo e($key); ?>][fee]"
                               value="<?php echo e($method['fee']); ?>" min="0" dir="ltr" placeholder="هزینه"
                               class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                        <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                            <input type="hidden" name="shipping_methods[<?php echo e($key); ?>][enabled]" value="0">
                            <input type="checkbox" name="shipping_methods[<?php echo e($key); ?>][enabled]" value="1"
                                   <?php if($method['enabled'] ?? true): echo 'checked'; endif; ?>
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            فعال
                        </label>

                        <input type="text" name="shipping_methods[<?php echo e($key); ?>][eta]"
                               value="<?php echo e($method['eta'] ?? ''); ?>" placeholder="زمان تحویل"
                               class="border border-line-strong bg-paper px-2 py-1.5 text-xs sm:col-span-3 focus:border-ink focus:outline-none">
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">سئو</h2>

            <div class="mt-4">
                <label for="meta_description" class="block text-xs text-muted">توضیح متای صفحه اصلی</label>
                <textarea id="meta_description" name="meta_description" rows="2"
                          class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none"><?php echo e(old('meta_description', $settings['meta_description'] ?? '')); ?></textarea>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="bg-ink px-6 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                ذخیره تنظیمات
            </button>

            <p class="text-[0.625rem] text-muted-light">
                کلیدهای درگاه پرداخت و پیامک فقط از طریق متغیرهای محیطی تنظیم می‌شوند.
            </p>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/settings/index.blade.php ENDPATH**/ ?>