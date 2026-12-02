<?php
    $faqItems = collect($faqs ?? [])->filter(fn ($faq) => filled($faq->question ?? null) && filled($faq->answer ?? null));
    $faqHeadingId = 'faqs-'.($faqContext ?? 'general');
?>

<?php if($faqItems->isNotEmpty()): ?>
    <section class="mt-14 border-t border-line pt-10" aria-labelledby="<?php echo e($faqHeadingId); ?>">
        <h2 id="<?php echo e($faqHeadingId); ?>" class="text-title font-semibold text-ink"><?php echo e($title ?? 'پرسش‌های متداول'); ?></h2>

        <div class="mt-5 divide-y divide-line border-y border-line">
            <?php $__currentLoopData = $faqItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium text-ink">
                        <span><?php echo e($faq->question); ?></span>
                        <i data-lucide="plus" class="h-4 w-4 shrink-0 text-muted transition-transform group-open:rotate-45" aria-hidden="true"></i>
                    </summary>
                    <p class="mt-3 text-sm leading-8 text-ink-mute"><?php echo e($faq->answer); ?></p>
                </details>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <p class="mt-3 text-[0.625rem] text-muted-light">
            پاسخ‌ها بر اساس اطلاعات واقعی محصول و فروشگاه نوشته شده‌اند.
        </p>
    </section>
<?php endif; ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/faqs.blade.php ENDPATH**/ ?>