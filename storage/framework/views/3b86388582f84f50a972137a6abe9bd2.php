<?php $__env->startSection('title', 'دستیار هوشمند'); ?>
<?php $__env->startSection('heading', 'دستیار هوشمند'); ?>
<?php $__env->startSection('subheading', 'پاسخ‌های مبتنی بر هوش مصنوعی با تکیه بر اطلاعات و محصولات فروشگاه'); ?>

<?php $__env->startSection('content'); ?>
    <div class="grid gap-4 xl:grid-cols-[1.2fr_1fr]">

        
        <div class="border border-line bg-paper p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">تنظیمات اتصال</h2>
                <span class="px-2 py-0.5 text-[0.5625rem] <?php echo e($enabled && $hasKey ? 'bg-success-wash text-success' : 'bg-surface text-muted'); ?>">
                    <?php echo e($enabled && $hasKey ? 'فعال' : 'غیرفعال'); ?>

                </span>
            </div>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', \App\Models\AssistantSetting::class)): ?>
                <form method="POST" action="<?php echo e(route('admin.assistant.update')); ?>" class="mt-4 space-y-4">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>

                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="enabled" value="1" <?php if($enabled): echo 'checked'; endif; ?> class="mt-0.5 h-3.5 w-3.5 accent-bronze">
                        <span>
                            <span class="block text-xs text-ink">استفاده از دستیار هوشمند</span>
                            <span class="block text-[0.625rem] text-muted">اگر خاموش باشد، درخواست‌ها به مدل ارسال نمی‌شوند.</span>
                        </span>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">آدرس سرویس (سازگار با OpenAI)</span>
                        <input type="url" name="base_url" required value="<?php echo e(old('base_url', $baseUrl)); ?>"
                               class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">مثلاً <span class="num">https://api.z.ai/api/paas/v4</span></span>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">نام مدل</span>
                        <input type="text" name="model" required value="<?php echo e(old('model', $model)); ?>"
                               class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">کلید API</span>
                        <input type="password" name="api_key" autocomplete="new-password"
                               placeholder="<?php echo e($hasKey ? 'کلید ذخیره شده است؛ برای تغییر مقدار جدید وارد کنید' : 'کلید API را وارد کنید'); ?>"
                               class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">کلید به‌صورت رمزنگاری‌شده ذخیره می‌شود و هرگز به مرورگر ارسال نمی‌شود.</span>
                    </label>

                    <?php if($hasKey): ?>
                        <label class="flex items-center gap-2 text-[0.6875rem] text-danger">
                            <input type="checkbox" name="clear_api_key" value="1" class="h-3.5 w-3.5 accent-danger">
                            حذف کلید ذخیره‌شده
                        </label>
                    <?php endif; ?>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">دستور سیستمی اختصاصی (اختیاری)</span>
                        <textarea name="system_prompt" rows="3"
                                  class="mt-1 w-full border border-line bg-paper px-3 py-2 text-xs leading-6 text-ink focus:border-bronze focus:outline-none"
                                  placeholder="مثلاً: لحن صمیمی و کوتاه باشد."><?php echo e(old('system_prompt', $systemPrompt)); ?></textarea>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">اطلاعات تکمیلی فروشگاه (اختیاری)</span>
                        <textarea name="extra_facts" rows="3"
                                  class="mt-1 w-full border border-line bg-paper px-3 py-2 text-xs leading-6 text-ink focus:border-bronze focus:outline-none"
                                  placeholder="ساعات کاری، شرایط ارسال، شرایط گارانتی…"><?php echo e(old('extra_facts', $extraFacts)); ?></textarea>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">نشانه ارجاع به کارشناس</span>
                        <input type="text" name="handoff_token" dir="ltr" value="<?php echo e(old('handoff_token', $handoffToken)); ?>"
                               class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">اگر مدل این نشانه را برگرداند، پاسخ ارسال نمی‌شود و گفتگو به کارشناس می‌رسد.</span>
                    </label>

                    <div class="border-t border-line pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-ink">ویجت سایت (صفحه اصلی)</span>
                            <span class="px-2 py-0.5 text-[0.5625rem] <?php echo e($publicEnabled ? 'bg-success-wash text-success' : 'bg-surface text-muted'); ?>">
                                <?php echo e($publicEnabled ? 'نمایش داده می‌شود' : 'مخفی'); ?>

                            </span>
                        </div>

                        <?php if($publicEnabled && ! $hasKey): ?>
                            <p class="mt-2 border border-danger/30 bg-danger-wash px-3 py-2 text-[0.625rem] leading-6 text-danger">
                                ویجت روی سایت نمایش داده می‌شود اما کلید API ثبت نشده است؛ تا زمان ثبت کلید، پاسخ‌ها با خطا مواجه می‌شوند.
                            </p>
                        <?php endif; ?>

                        <label class="mt-3 flex items-start gap-3">
                            <input type="checkbox" name="public_enabled" value="1" <?php if($publicEnabled): echo 'checked'; endif; ?> class="mt-0.5 h-3.5 w-3.5 accent-bronze">
                            <span>
                                <span class="block text-xs text-ink">نمایش دستیار برای بازدیدکنندگان</span>
                                <span class="block text-[0.625rem] text-muted">با فعال کردن، ویجت در صفحه اصلی ظاهر می‌شود؛ با غیرفعال کردن کاملاً حذف می‌شود.</span>
                            </span>
                        </label>

                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-[0.6875rem] text-muted">عنوان ویجت</span>
                                <input type="text" name="widget_title" maxlength="80" value="<?php echo e(old('widget_title', $widgetTitle)); ?>"
                                       class="mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                            </label>

                            <label class="block">
                                <span class="text-[0.6875rem] text-muted">جای دکمه</span>
                                <select name="widget_position" class="mt-1 h-9 w-full border border-line bg-paper px-2 text-xs focus:border-bronze focus:outline-none">
                                    <option value="right" <?php if($widgetPosition === 'right'): echo 'selected'; endif; ?>>پایین راست</option>
                                    <option value="left" <?php if($widgetPosition === 'left'): echo 'selected'; endif; ?>>پایین چپ</option>
                                </select>
                            </label>
                        </div>

                        <label class="mt-3 block">
                            <span class="text-[0.6875rem] text-muted">پیام خوش‌آمد</span>
                            <textarea name="welcome_message" rows="2" maxlength="500"
                                      class="mt-1 w-full border border-line bg-paper px-3 py-2 text-xs leading-6 text-ink focus:border-bronze focus:outline-none"><?php echo e(old('welcome_message', $welcomeMessage)); ?></textarea>
                        </label>

                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-[0.6875rem] text-muted">رنگ اصلی</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <input type="color" name="widget_color" value="<?php echo e(old('widget_color', $widgetColor)); ?>"
                                           class="h-9 w-12 cursor-pointer border border-line bg-paper p-0.5">
                                    <span class="num text-[0.625rem] text-muted" dir="ltr"><?php echo e($widgetColor); ?></span>
                                </div>
                            </label>

                            <label class="block">
                                <span class="text-[0.6875rem] text-muted">تصویر دستیار (اختیاری)</span>
                                <input type="url" name="widget_avatar" dir="ltr" maxlength="500"
                                       value="<?php echo e(old('widget_avatar', $widgetAvatar)); ?>" placeholder="https://…"
                                       class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                                <span class="mt-1 block text-[0.625rem] text-muted-light">خالی بگذارید تا آیکون پیش‌فرض استفاده شود.</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-[0.6875rem] text-paper hover:bg-ink-soft">
                        ذخیره تنظیمات
                    </button>
                </form>
            <?php else: ?>
                <p class="mt-4 text-xs text-muted">ویرایش تنظیمات فقط برای مدیر فروشگاه مجاز است.</p>
            <?php endif; ?>
        </div>

        <div class="space-y-4">
            
            <div class="border border-line bg-paper p-5"
                 x-data="{
                    message: '',
                    reply: '',
                    error: '',
                    loading: false,
                    async run() {
                        this.loading = true;
                        this.reply = '';
                        this.error = '';
                        try {
                            const response = await fetch('<?php echo e(route('admin.assistant.test')); ?>', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': window.akCsrf,
                                },
                                body: JSON.stringify({ message: this.message }),
                            });
                            const data = await response.json();
                            if (data.ok) {
                                this.reply = data.reply;
                            } else {
                                this.error = data.error || 'خطا در دریافت پاسخ.';
                            }
                        } catch (e) {
                            this.error = 'ارتباط با سرور برقرار نشد.';
                        } finally {
                            this.loading = false;
                        }
                    }
                 }">
                <h2 class="text-sm font-semibold text-ink">آزمایش دستیار</h2>
                <p class="mt-1 text-[0.6875rem] text-muted">پاسخ مدل با همان دانش و محدودیت‌های دستیار ساخته می‌شود.</p>

                <div class="mt-3 flex gap-2">
                    <input type="text" x-model="message" @keydown.enter.prevent="message.trim() !== '' && run()"
                           placeholder="قیمت عینک آفتابی چنده؟"
                           class="h-9 flex-1 border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                    <button type="button" @click="run()" :disabled="loading || message.trim() === ''"
                            class="h-9 bg-ink px-4 text-[0.6875rem] text-paper hover:bg-ink-soft disabled:opacity-50">
                        <span x-show="! loading">ارسال</span>
                        <span x-show="loading" x-cloak>…</span>
                    </button>
                </div>

                <div x-show="reply" x-cloak class="mt-3 whitespace-pre-line border border-line bg-surface p-3 text-[0.6875rem] leading-6 text-ink" x-text="reply"></div>
                <p x-show="error" x-cloak class="mt-2 text-[0.6875rem] text-danger" x-text="error"></p>
            </div>

            
            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">دانش دستیار</h2>
                <p class="mt-2 text-[0.625rem] leading-6 text-muted">
                    مدل فقط از اطلاعات زیر پاسخ می‌دهد و هیچ قیمت یا موجودیتی از خودش نمی‌سازد. اگر پاسخ را نداند،
                    درخواست به کارشناس ارجاع داده می‌شود.
                </p>

                <dl class="mt-3 space-y-2 text-[0.6875rem]">
                    <?php $__currentLoopData = $shopFacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-muted"><?php echo e(match ($label) {
                                'store_name' => 'نام فروشگاه',
                                'address' => 'آدرس',
                                'phone' => 'تلفن',
                                'tagline' => 'شعار',
                                default => $label,
                            }); ?></dt>
                            <dd class="text-end text-ink"><?php echo e($value !== '' ? $value : '—'); ?></dd>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <div class="flex items-center justify-between border-t border-line pt-2">
                        <dt class="text-muted">محصولات کاتالوگ</dt>
                        <dd class="text-ink">به‌صورت خودکار از پایگاه داده خوانده می‌شود</dd>
                    </div>
                </dl>

                <a href="<?php echo e(route('admin.settings.index')); ?>" class="mt-3 block text-[0.625rem] text-bronze hover:underline">
                    ویرایش اطلاعات فروشگاه
                </a>
            </div>

            
            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">پیش‌نمایش دستور ارسالی به مدل</h2>
                <pre dir="ltr" class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap border border-line bg-surface p-3 text-[0.625rem] leading-5 text-muted"><?php echo e($promptPreview); ?></pre>
                <p class="mt-2 text-[0.625rem] text-muted-light">با اجرای <code class="num">php artisan assistant:ask "سوال" --context</code> نیز قابل مشاهده است.</p>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/assistant/index.blade.php ENDPATH**/ ?>