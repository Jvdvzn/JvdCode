<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo $__env->yieldContent('title'); ?> | <?php echo e(\App\Support\StoreContact::name()); ?></title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            background: #f6f3ec; color: #101010;
            font-family: Vazirmatn, 'Segoe UI', Tahoma, sans-serif;
            padding: 24px;
        }
        .card { max-width: 520px; width: 100%; background: #fff; border: 1px solid #e4e0d6; padding: 40px 32px; text-align: center; }
        .wordmark { font-family: Georgia, serif; letter-spacing: .18em; font-size: 13px; color: #8c6b41; }
        .code { font-family: 'Segoe UI', monospace; font-size: 56px; font-weight: 300; color: #101010; margin: 16px 0 4px; }
        h1 { font-size: 18px; font-weight: 600; margin: 8px 0 12px; }
        p { font-size: 13px; line-height: 2; color: #6e6e66; margin: 0 0 24px; }
        a.button { display: inline-block; background: #101010; color: #fff; text-decoration: none; padding: 10px 22px; font-size: 12px; }
        a.secondary { display: inline-block; margin-top: 14px; color: #6e6e66; font-size: 11px; text-decoration: none; }
    </style>
</head>
<body>
    <main class="card">
        <div class="wordmark"><?php echo e(\App\Support\StoreContact::name()); ?></div>
        <div class="code"><?php echo $__env->yieldContent('code'); ?></div>
        <h1><?php echo $__env->yieldContent('title'); ?></h1>
        <p><?php echo $__env->yieldContent('message'); ?></p>
        <a class="button" href="<?php echo e(url('/')); ?>">بازگشت به فروشگاه</a>
        <br>
        <a class="secondary" href="mailto:<?php echo e(config('mail.from.address')); ?>">تماس با پشتیبانی</a>
    </main>
</body>
</html>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/errors/layout.blade.php ENDPATH**/ ?>