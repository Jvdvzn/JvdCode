<?php $__env->startSection('title', 'ورود | '.config('app.name')); ?>

<?php $__env->startSection('form'); ?>
    <h1 class="text-title font-semibold text-ink">ورود به حساب</h1>
    <p class="mt-2 text-sm text-muted">
        با ایمیل یا شماره موبایل وارد شوید.
    </p>

    <?php if($errors->any()): ?>
        <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <p><?php echo e($error); ?></p>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo e(route('login.attempt')); ?>" method="POST" class="mt-8 space-y-4">
        <?php echo csrf_field(); ?>

        <div>
            <label for="identifier" class="block text-xs text-muted">ایمیل یا موبایل</label>
            <input
                id="identifier"
                type="text"
                name="identifier"
                value="<?php echo e(old('identifier')); ?>"
                required
                autofocus
                autocomplete="username"
                dir="ltr"
                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none"
            >
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="block text-xs text-muted">رمز عبور</label>
                <a href="<?php echo e(route('password.request')); ?>" class="text-[0.6875rem] text-bronze hover:underline">
                    فراموش کردم
                </a>
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                dir="ltr"
                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none"
            >
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-xs text-muted">
            <input type="checkbox" name="remember" value="1"
                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
            مرا به خاطر بسپار
        </label>

        <button type="submit"
                class="w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
            ورود
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        حساب ندارید؟
        <a href="<?php echo e(route('register')); ?>" class="text-bronze hover:underline">ثبت‌نام کنید</a>
    </p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/auth/login.blade.php ENDPATH**/ ?>