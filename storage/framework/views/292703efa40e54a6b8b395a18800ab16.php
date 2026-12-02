<!DOCTYPE html>
<html lang="fa" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo $__env->yieldContent('title', $seoTitle ?? (config('app.name').' | عینک طبی و آفتابی')); ?></title>
    <meta name="description" content="<?php echo $__env->yieldContent('meta_description', $seoDescription ?? 'فروشگاه عینک طبی و آفتابی — انتخابی برای خاص‌پسندها.'); ?>">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo e(config('app.name')); ?>">
    <meta property="og:title" content="<?php echo $__env->yieldContent('title', config('app.name')); ?>">
    <meta property="og:description" content="<?php echo $__env->yieldContent('meta_description', 'فروشگاه عینک طبی و آفتابی'); ?>">
    <?php if (! empty(trim($__env->yieldContent('og_image')))): ?>
        <meta property="og:image" content="<?php echo $__env->yieldContent('og_image'); ?>">
    <?php endif; ?>

    <link rel="canonical" href="<?php echo e(url()->current()); ?>">

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>

    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="min-h-screen bg-ivory text-ink antialiased">

    <a href="#main" class="skip-link bg-ink px-4 py-2 text-sm font-medium text-ivory">رفتن به محتوا</a>

    
    <div data-cart-scope x-data="header({ cartCount: <?php echo e((int) ($cartCount ?? 0)); ?> })">
        <?php echo $__env->make('partials.announcement-bar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <main id="main">
            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.cart-drawer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <?php echo $__env->make('partials.toasts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <script>
        window.akCsrf = <?php echo json_encode(csrf_token(), 15, 512) ?>;
        window.akRoutes = {
            suggest: <?php echo json_encode(route('suggest'), 15, 512) ?>,
            cartAdd: <?php echo json_encode(route('cart.add'), 15, 512) ?>,
            cartDrawer: <?php echo json_encode(route('cart.drawer'), 15, 512) ?>,
        };
        window.akBoot = {
            cartCount: <?php echo e((int) ($cartCount ?? 0)); ?>,
            cartSubtotal: <?php echo e((int) ($cartSubtotal ?? 0)); ?>,
        };
    </script>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/layouts/app.blade.php ENDPATH**/ ?>