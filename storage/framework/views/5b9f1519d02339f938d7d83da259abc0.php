<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', \App\Support\StoreContact::name()); ?></title>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="min-h-screen bg-ivory text-ink antialiased">

    <div class="grid min-h-screen lg:grid-cols-2">

        
        <aside class="relative hidden flex-col justify-between bg-ink p-12 text-ivory lg:flex">
            <a href="<?php echo e(route('home')); ?>" class="wordmark text-xl"><?php echo e(\App\Support\StoreContact::name()); ?></a>

            <div>
                <p class="eyebrow text-bronze-soft">عینک طبی و آفتابی</p>
                <p class="mt-5 text-headline font-semibold leading-tight">
                    انتخابی برای<br>خاص‌پسندها
                </p>
                <p class="mt-6 max-w-sm text-sm leading-relaxed text-ivory/60">
                    مجموعه‌ای از فریم‌های طبی و عینک‌های آفتابی، با مشاوره برای انتخاب فریم مناسب صورت شما.
                </p>
            </div>

            <p class="text-xs text-ivory/40">ارسال به سراسر کشور</p>
        </aside>

        
        <main class="flex items-center justify-center px-6 py-16">
            <div class="w-full max-w-sm">
                <a href="<?php echo e(route('home')); ?>" class="wordmark text-lg text-ink lg:hidden"><?php echo e(\App\Support\StoreContact::name()); ?></a>

                <div class="mt-8 lg:mt-0">
                    <?php echo $__env->yieldContent('form'); ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        window.akCsrf = <?php echo json_encode(csrf_token(), 15, 512) ?>;
        window.akRoutes = {
            suggest: <?php echo json_encode(route('suggest'), 15, 512) ?>,
            cartAdd: <?php echo json_encode(route('cart.add'), 15, 512) ?>,
            cartDrawer: <?php echo json_encode(route('cart.drawer'), 15, 512) ?>,
        };
        window.akBoot = { cartCount: 0, cartSubtotal: 0 };
    </script>
</body>
</html>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/layouts/auth.blade.php ENDPATH**/ ?>