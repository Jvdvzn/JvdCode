<div
    x-data="toasts"
    data-flash="<?php echo e(session('status')); ?>"
    class="pointer-events-none fixed start-6 end-6 bottom-[max(1.5rem,env(safe-area-inset-bottom))] z-[90] flex max-w-sm flex-col gap-2"
    aria-live="polite"
    aria-atomic="false"
>
    <template x-for="toast in items" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            class="pointer-events-auto flex items-start justify-between gap-3 border px-4 py-3 text-sm shadow-sm"
            :class="{
                'border-success/30 bg-success-wash text-success': toast.tone === 'success',
                'border-danger/30 bg-danger-wash text-danger': toast.tone === 'danger',
                'border-line bg-paper text-ink': toast.tone !== 'success' && toast.tone !== 'danger',
            }"
        >
            <span x-text="toast.message"></span>
            <button type="button" @click="dismiss(toast.id)" aria-label="بستن" class="shrink-0 opacity-60 hover:opacity-100">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    </template>
</div>

<?php if($errors->any()): ?>
    <div class="pointer-events-none fixed start-6 end-6 bottom-[max(1.5rem,env(safe-area-inset-bottom))] z-[90] max-w-sm" role="alert">
        <div class="pointer-events-auto border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger shadow-sm">
            <ul class="space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/toasts.blade.php ENDPATH**/ ?>