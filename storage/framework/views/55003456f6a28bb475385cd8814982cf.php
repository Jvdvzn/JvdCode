<?php
    $footerCategories = \App\Models\Category::query()->active()->roots()->orderBy('position')->limit(5)->get();
    $footerPages = \App\Models\Page::query()->published()->orderBy('title')->get();
?>

<footer class="mt-24 border-t border-line bg-ivory-deep/40">
    <div class="container-shop py-16">
        <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-4">

            
            <div class="lg:col-span-1">
                <p class="wordmark text-xl text-ink">AK Optic</p>
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    <?php echo e($storeTagline ?? 'عینک طبی و آفتابی'); ?>

                </p>

                <?php if(! empty($storeAddress)): ?>
                    <p class="mt-4 flex items-start gap-2 text-sm leading-relaxed text-muted">
                        <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-bronze"></i>
                        <span><?php echo e($storeAddress); ?></span>
                    </p>
                <?php endif; ?>

                <?php if(! empty($storePhone)): ?>
                    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
                        <i data-lucide="phone" class="h-4 w-4 shrink-0 text-bronze"></i>
                        <a href="tel:<?php echo e($storePhone); ?>" class="num link-underline hover:link-underline-active"><?php echo e($storePhone); ?></a>
                    </p>
                <?php endif; ?>

                <?php if(! empty($storeEmail)): ?>
                    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
                        <i data-lucide="mail" class="h-4 w-4 shrink-0 text-bronze"></i>
                        <a href="mailto:<?php echo e($storeEmail); ?>" class="link-underline hover:link-underline-active"><?php echo e($storeEmail); ?></a>
                    </p>
                <?php endif; ?>
            </div>

            
            <nav aria-label="دسته‌بندی‌ها">
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">فروشگاه</h2>
                <ul class="mt-4 space-y-2.5">
                    <li>
                        <a href="<?php echo e(route('catalog.index')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">
                            همه محصولات
                        </a>
                    </li>
                    <?php $__currentLoopData = $footerCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="<?php echo e(route('catalog.index', ['category' => $category->slug])); ?>"
                               class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">
                                <?php echo e($category->name); ?>

                            </a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </nav>

            
            <nav aria-label="حساب کاربری">
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">حساب من</h2>
                <ul class="mt-4 space-y-2.5">
                    <?php if(auth()->guard()->check()): ?>
                        <li><a href="<?php echo e(route('account.profile')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">پروفایل</a></li>
                        <li><a href="<?php echo e(route('account.orders')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">سفارش‌های من</a></li>
                        <li><a href="<?php echo e(route('account.addresses')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">آدرس‌ها</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo e(route('login')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">ورود</a></li>
                        <li><a href="<?php echo e(route('register')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">ثبت‌نام</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo e(route('cart.index')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">سبد خرید</a></li>
                    <li><a href="<?php echo e(route('wishlist.index')); ?>" class="text-sm text-muted link-underline hover:text-ink hover:link-underline-active">علاقه‌مندی‌ها</a></li>
                </ul>
            </nav>

            
            <div>
                <h2 class="text-xs font-semibold tracking-[0.18em] text-ink">خبرنامه</h2>
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    از تازه‌های فروشگاه باخبر شوید.
                </p>

                <form action="<?php echo e(route('newsletter.subscribe')); ?>" method="POST" class="mt-4">
                    <?php echo csrf_field(); ?>
                    <label for="newsletter-email" class="sr-only">ایمیل</label>
                    <div class="flex">
                        <input
                            id="newsletter-email"
                            type="email"
                            name="email"
                            required
                            dir="ltr"
                            placeholder="you@example.com"
                            class="min-w-0 flex-1 border border-line-strong bg-paper px-3 py-2.5 text-sm placeholder:text-muted-light focus:border-ink focus:outline-none"
                        >
                        <button type="submit"
                                class="shrink-0 bg-ink px-4 py-2.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            عضویت
                        </button>
                    </div>
                </form>

                <?php if(! empty($storeInstagram)): ?>
                    <a href="<?php echo e($storeInstagram); ?>" target="_blank" rel="noopener noreferrer"
                       class="mt-6 inline-flex items-center gap-2 text-sm text-ink link-underline hover:link-underline-active">
                        <?php if (isset($component)) { $__componentOriginala04f99305f14cf893d69eb97c05cb1f4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala04f99305f14cf893d69eb97c05cb1f4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.instagram-mark','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('instagram-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala04f99305f14cf893d69eb97c05cb1f4)): ?>
<?php $attributes = $__attributesOriginala04f99305f14cf893d69eb97c05cb1f4; ?>
<?php unset($__attributesOriginala04f99305f14cf893d69eb97c05cb1f4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala04f99305f14cf893d69eb97c05cb1f4)): ?>
<?php $component = $__componentOriginala04f99305f14cf893d69eb97c05cb1f4; ?>
<?php unset($__componentOriginala04f99305f14cf893d69eb97c05cb1f4); ?>
<?php endif; ?>
                        <span dir="ltr">@ak._optic</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="border-t border-line">
        <div class="container-shop flex flex-col items-center justify-between gap-3 pt-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-xs text-muted sm:flex-row">
            <p><?php echo e($footerNote ?? ('© '.now()->format('Y').' AK Optic — تمام حقوق محفوظ است.')); ?></p>

            <ul class="flex flex-wrap items-center gap-4">
                <?php $__currentLoopData = $footerPages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li>
                        <a href="<?php echo e(route('page.show', $page->slug)); ?>" class="link-underline hover:text-ink hover:link-underline-active">
                            <?php echo e($page->title); ?>

                        </a>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
</footer>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/footer.blade.php ENDPATH**/ ?>