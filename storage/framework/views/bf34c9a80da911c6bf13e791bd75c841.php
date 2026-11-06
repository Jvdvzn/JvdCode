<?php
    $announcements = \App\Models\AnnouncementMessage::query()->active()->pluck('text');
?>

<?php if($announcements->isNotEmpty()): ?>
    
    <div class="bg-ink text-ivory" style="height: var(--announcement-height)">
        <div class="container-shop flex h-full items-center justify-center overflow-hidden">
            <p class="text-[0.6875rem] font-medium tracking-[0.18em] text-ivory/90">
                <?php echo e($announcements->first()); ?>

            </p>

            <?php if($announcements->count() > 1): ?>
                <span class="mx-3 text-ivory/30" aria-hidden="true">|</span>
                <p class="hidden text-[0.6875rem] tracking-[0.18em] text-ivory/60 sm:block">
                    <?php echo e($announcements->slice(1)->join(' · ')); ?>

                </p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/announcement-bar.blade.php ENDPATH**/ ?>