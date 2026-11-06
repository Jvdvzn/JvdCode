<?php $__env->startSection('title', ($product->meta_title ?: $product->name).' | '.config('app.name')); ?>
<?php $__env->startSection('meta_description', $product->meta_description ?: ($product->short_description ?: $product->name)); ?>
<?php $__env->startSection('og_image', $product->thumbnailUrl()); ?>

<?php
    $variants = $product->activeVariants;
    $singleVariant = $variants->count() === 1 ? $variants->first() : null;
    $defaultVariant = $singleVariant;
    $basePrice = $product->priceFor($defaultVariant);
    $baseCompare = $product->compareAtPriceFor($defaultVariant);
    $baseStock = $singleVariant?->stock ?? (int) $product->stock;

    $variantPayload = $variants->map(fn ($variant) => [
        'id' => $variant->id,
        'name' => $variant->name,
        'price' => $product->priceFor($variant),
        'compare_at_price' => $product->compareAtPriceFor($variant),
        'stock' => max(0, (int) $variant->stock),
    ])->values()->all();

    $isWishlisted = auth()->check()
        && auth()->user()->wishlist()->first()?->items()->where('product_id', $product->id)->exists();
?>

<?php $__env->startSection('content'); ?>
    <div class="container-shop py-8">
        <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="<?php echo e(route('home')); ?>" class="hover:text-ink">خانه</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="<?php echo e(route('catalog.index')); ?>" class="hover:text-ink">فروشگاه</a></li>
                <?php if($product->category): ?>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="<?php echo e(route('catalog.index', ['category' => $product->category->slug])); ?>" class="hover:text-ink">
                            <?php echo e($product->category->name); ?>

                        </a>
                    </li>
                <?php endif; ?>
                <li aria-hidden="true">/</li>
                <li class="text-ink"><?php echo e($product->name); ?></li>
            </ol>
        </nav>
    </div>

    <div
        class="container-shop pb-16"
        x-data="productDetail(<?php echo \Illuminate\Support\Js::from([
            'productId' => $product->id,
            'variants' => $variantPayload,
            'defaultVariantId' => $defaultVariant?->id,
            'basePrice' => $basePrice,
            'compareAtPrice' => $baseCompare,
            'baseStock' => $baseStock,
            'maxQuantity' => max(1, min(20, $baseStock)),
        ])->toHtml() ?>)"
    >
        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">

            
            <div x-data="{ active: 0, zoom: false }" class="lg:sticky lg:top-28 lg:self-start">
                <div class="relative overflow-hidden bg-surface">
                    <?php $__empty_1 = true; $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <img
                            x-show="active === <?php echo e($index); ?>"
                            src="<?php echo e($image->url()); ?>"
                            alt="<?php echo e($image->alt ?: $product->name); ?>"
                            width="800"
                            height="1000"
                            class="aspect-[4/5] w-full cursor-zoom-in object-cover transition-transform duration-500"
                            :class="zoom && 'scale-[1.6] cursor-zoom-out'"
                            @click="zoom = ! zoom"
                            <?php if($index === 0): ?> fetchpriority="high" decoding="sync" <?php else: ?> loading="lazy" decoding="async" <?php endif; ?>
                        >
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <img src="<?php echo e($product->thumbnailUrl()); ?>" alt="<?php echo e($product->name); ?>"
                             class="aspect-[4/5] w-full object-cover" width="800" height="1000" fetchpriority="high" decoding="sync">
                    <?php endif; ?>
                </div>

                <?php if($product->images->count() > 1): ?>
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button"
                                    class="overflow-hidden border transition-colors"
                                    :class="active === <?php echo e($index); ?> ? 'border-ink' : 'border-transparent hover:border-line-strong'"
                                    @click="active = <?php echo e($index); ?>; zoom = false"
                                    aria-label="تصویر <?php echo e($index + 1); ?>">
                                <img src="<?php echo e($image->url()); ?>" alt="" class="aspect-square w-full object-cover" loading="lazy">
                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

            
            <div>
                <?php if($product->brand): ?>
                    <p class="text-[0.6875rem] tracking-[0.16em] text-muted-light"><?php echo e($product->brand->name); ?></p>
                <?php endif; ?>

                <h1 class="mt-2 text-headline font-semibold leading-tight text-ink"><?php echo e($product->name); ?></h1>

                <?php if($product->rating_count > 0): ?>
                    <div class="mt-3 flex items-center gap-3">
                        <?php if (isset($component)) { $__componentOriginal077a61d60611f096a94f8e1725d6bb16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal077a61d60611f096a94f8e1725d6bb16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.rating-stars','data' => ['rating' => $product->rating_avg]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('rating-stars'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['rating' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product->rating_avg)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $attributes = $__attributesOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $component = $__componentOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__componentOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
                        <span class="num text-xs text-muted">
                            <?php echo e(number_format((float) $product->rating_avg, 1)); ?> از ۵ (<?php echo e($product->rating_count); ?> نظر)
                        </span>
                    </div>
                <?php endif; ?>

                <?php if($product->short_description): ?>
                    <p class="mt-4 text-sm leading-relaxed text-muted"><?php echo e($product->short_description); ?></p>
                <?php endif; ?>

                
                <div class="mt-6 flex items-baseline gap-3">
                    <span class="num text-3xl font-semibold text-ink" x-text="new Intl.NumberFormat('fa-IR').format(price)"></span>
                    <span class="text-sm text-muted">تومان</span>

                    <template x-if="discounted">
                        <span class="num text-sm text-muted-light line-through"
                              x-text="new Intl.NumberFormat('fa-IR').format(compareAtPrice)"></span>
                    </template>

                    <template x-if="discounted">
                        <span class="num bg-danger px-2 py-0.5 text-xs font-semibold text-white"
                              x-text="'٪' + discountPercent"></span>
                    </template>
                </div>

                
                <?php if($variants->isNotEmpty()): ?>
                    <div class="mt-8">
                        <p class="text-xs font-semibold tracking-[0.16em] text-ink">رنگ / تنوع</p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <?php $__currentLoopData = $variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $variant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <button
                                    type="button"
                                    class="border px-4 py-2 text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                                    :class="variantId === <?php echo e($variant->id); ?> ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-ink hover:border-ink'"
                                    @click="select({ id: <?php echo e($variant->id); ?>, stock: <?php echo e(max(0, (int) $variant->stock)); ?> })"
                                    <?php if($variant->stock <= 0): echo 'disabled'; endif; ?>
                                >
                                    <?php echo e($variant->name); ?>

                                </button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endif; ?>

                
                <div class="mt-8 space-y-4">
                    <div class="flex items-center gap-4">
                        <div class="inline-flex items-center border border-line-strong">
                            <button type="button" @click="decrement()" class="px-3 py-2.5 text-ink disabled:opacity-30"
                                    :disabled="quantity <= 1" aria-label="کاهش تعداد">
                                <i data-lucide="minus" class="h-4 w-4"></i>
                            </button>
                            <span class="num w-10 text-center text-sm" x-text="quantity"></span>
                            <button type="button" @click="increment()" class="px-3 py-2.5 text-ink disabled:opacity-30"
                                    :disabled="quantity >= maxQuantity" aria-label="افزایش تعداد">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                            </button>
                        </div>

                        <p class="text-xs" :class="inStock ? 'text-success' : 'text-danger'">
                            <span x-show="inStock">موجود — <span class="num" x-text="stock"></span> عدد</span>
                            <span x-show="! inStock">ناموجود</span>
                        </p>
                    </div>

                    <p x-show="error" x-text="error" class="text-sm text-danger"></p>

                    <div class="flex flex-wrap gap-3">
                        <form id="add-to-cart-form" action="<?php echo e(route('cart.add')); ?>" method="POST"
                              class="flex-1" @submit="add($event)">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                            <input type="hidden" name="variant_id" :value="variantId">
                            <input type="hidden" name="quantity" :value="quantity">

                            <button
                                type="submit"
                                class="w-full bg-ink px-6 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90 disabled:opacity-40"
                                :disabled="! inStock || adding"
                            >
                                <span x-show="! adding">افزودن به سبد خرید</span>
                                <span x-show="adding" x-cloak>در حال افزودن…</span>
                            </button>
                        </form>

                        
                        <form action="<?php echo e(route('cart.buy-now')); ?>" method="POST" class="flex-1">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                            <input type="hidden" name="variant_id" :value="variantId">
                            <input type="hidden" name="quantity" :value="quantity">

                            <button
                                type="submit"
                                class="w-full border border-line-strong px-6 py-3.5 text-sm text-ink transition-colors hover:bg-surface disabled:opacity-40"
                                :disabled="! inStock"
                            >
                                خرید سریع
                            </button>
                        </form>

                        <?php if(auth()->guard()->check()): ?>
                            <form action="<?php echo e(route('wishlist.toggle', $product)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="submit"
                                        class="inline-flex h-[3.25rem] w-[3.25rem] items-center justify-center border border-line-strong transition-colors hover:bg-surface"
                                        aria-label="افزودن به علاقه‌مندی‌ها">
                                    <i data-lucide="heart" class="h-5 w-5 <?php echo e($isWishlisted ? 'fill-danger text-danger' : 'text-ink'); ?>"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                
                <div class="mt-6 flex items-center gap-3 border-t border-line pt-5">
                    <span class="text-xs text-muted">اشتراک‌گذاری</span>

                    <a href="https://t.me/share/url?url=<?php echo e(urlencode($product->path())); ?>&text=<?php echo e(urlencode($product->name)); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="text-muted transition-colors hover:text-ink" aria-label="اشتراک در تلگرام">
                        <i data-lucide="send" class="h-4 w-4"></i>
                    </a>

                    <a href="https://wa.me/?text=<?php echo e(urlencode($product->name.' '.$product->path())); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="text-muted transition-colors hover:text-ink" aria-label="اشتراک در واتس‌اپ">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                    </a>

                    <button type="button"
                            class="text-muted transition-colors hover:text-ink"
                            x-data
                            @click="navigator.clipboard?.writeText('<?php echo e($product->path()); ?>'); $dispatch('toast:push', { detail: { message: 'لینک کپی شد.', tone: 'success' } })"
                            aria-label="کپی لینک">
                        <i data-lucide="link" class="h-4 w-4"></i>
                    </button>
                </div>

                
                <?php
                    $specs = array_filter([
                        'شکل فریم' => $product->frame_shape,
                        'جنس فریم' => $product->frame_material,
                        'نوع عدسی' => $product->lens_type,
                        'جنسیت' => $product->gender?->label(),
                        'کد کالا' => $product->sku,
                    ]);
                ?>

                <?php if(! empty($specs)): ?>
                    <dl class="mt-8 divide-y divide-line border-y border-line text-sm">
                        <?php $__currentLoopData = $specs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-muted"><?php echo e($label); ?></dt>
                                <dd class="text-ink <?php echo e($label === 'کد کالا' ? 'num' : ''); ?>"><?php echo e($value); ?></dd>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </dl>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="mt-20 grid gap-12 lg:grid-cols-[1fr_20rem]">
            <div>
                <?php if($product->description): ?>
                    <section aria-labelledby="description-heading">
                        <h2 id="description-heading" class="text-title font-semibold text-ink">توضیحات</h2>
                        <div class="mt-4 space-y-3 text-sm leading-7 text-ink-mute">
                            <?php echo nl2br(e($product->description)); ?>

                        </div>
                    </section>
                <?php endif; ?>

                <section class="mt-14" aria-labelledby="reviews-heading">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                        <h2 id="reviews-heading" class="text-title font-semibold text-ink">
                            نظرات
                            <span class="num text-sm font-normal text-muted">(<?php echo e($reviewSummary['count']); ?>)</span>
                        </h2>
                        <?php if (isset($component)) { $__componentOriginal077a61d60611f096a94f8e1725d6bb16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal077a61d60611f096a94f8e1725d6bb16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.rating-stars','data' => ['rating' => $reviewSummary['average'],'size' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('rating-stars'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['rating' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($reviewSummary['average']),'size' => 'h-4 w-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $attributes = $__attributesOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $component = $__componentOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__componentOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
                    </div>

                    <?php if($reviews->isEmpty()): ?>
                        <p class="mt-6 text-sm text-muted">هنوز نظری برای این محصول ثبت نشده است.</p>
                    <?php else: ?>
                        <ul class="mt-6 divide-y divide-line">
                            <?php $__currentLoopData = $reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="py-5">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-8 w-8 items-center justify-center bg-ivory-deep text-xs font-semibold text-ink">
                                                <?php echo e($review->user?->initials() ?? 'ک'); ?>

                                            </span>
                                            <span class="text-sm text-ink"><?php echo e($review->user?->name ?? 'کاربر'); ?></span>
                                        </div>
                                        <?php if (isset($component)) { $__componentOriginal077a61d60611f096a94f8e1725d6bb16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal077a61d60611f096a94f8e1725d6bb16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.rating-stars','data' => ['rating' => $review->rating]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('rating-stars'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['rating' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($review->rating)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $attributes = $__attributesOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $component = $__componentOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__componentOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
                                    </div>

                                    <?php if($review->title): ?>
                                        <p class="mt-3 text-sm font-medium text-ink"><?php echo e($review->title); ?></p>
                                    <?php endif; ?>

                                    <?php if($review->body): ?>
                                        <p class="mt-1.5 text-sm leading-6 text-muted"><?php echo e($review->body); ?></p>
                                    <?php endif; ?>

                                    <?php if($review->admin_reply): ?>
                                        <div class="mt-3 border-s-2 border-bronze/40 bg-surface px-4 py-3">
                                            <p class="text-[0.6875rem] font-semibold text-bronze">پاسخ فروشگاه</p>
                                            <p class="mt-1 text-sm leading-6 text-muted"><?php echo e($review->admin_reply); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <p class="num mt-3 text-[0.6875rem] text-muted-light">
                                        <?php echo e(\App\Support\Persian::digits($review->created_at->format('Y/m/d'))); ?>

                                    </p>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>

                        <div class="mt-6"><?php echo e($reviews->links()); ?></div>
                    <?php endif; ?>
                </section>
            </div>

            
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="border border-line bg-paper p-6">
                    <p class="num text-4xl font-semibold text-ink">
                        <?php echo e(number_format($reviewSummary['average'], 1)); ?>

                    </p>
                    <?php if (isset($component)) { $__componentOriginal077a61d60611f096a94f8e1725d6bb16 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal077a61d60611f096a94f8e1725d6bb16 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.rating-stars','data' => ['rating' => $reviewSummary['average'],'class' => 'mt-2','size' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('rating-stars'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['rating' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($reviewSummary['average']),'class' => 'mt-2','size' => 'h-4 w-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $attributes = $__attributesOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__attributesOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal077a61d60611f096a94f8e1725d6bb16)): ?>
<?php $component = $__componentOriginal077a61d60611f096a94f8e1725d6bb16; ?>
<?php unset($__componentOriginal077a61d60611f096a94f8e1725d6bb16); ?>
<?php endif; ?>

                    <ul class="mt-5 space-y-1.5">
                        <?php $__currentLoopData = $reviewSummary['breakdown']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $star => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="flex items-center gap-2 text-xs text-muted">
                                <span class="num w-3"><?php echo e(\App\Support\Persian::digits($star)); ?></span>
                                <i data-lucide="star" class="h-3 w-3 text-bronze"></i>
                                <span class="h-1.5 flex-1 bg-ivory-deep">
                                    <span class="block h-full bg-bronze"
                                          style="width: <?php echo e($reviewSummary['count'] > 0 ? round(($count / $reviewSummary['count']) * 100) : 0); ?>%"></span>
                                </span>
                                <span class="num w-6 text-end"><?php echo e(\App\Support\Persian::digits($count)); ?></span>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>

                    <?php if(auth()->guard()->check()): ?>
                        <?php if($canReview): ?>
                            <details class="group mt-6 border border-line-strong">
                                <summary class="cursor-pointer px-4 py-2.5 text-center text-sm text-ink transition-colors hover:bg-surface">
                                    ثبت نظر
                                </summary>

                                <form action="<?php echo e(route('product.reviews.store', $product)); ?>" method="POST" class="space-y-3 border-t border-line p-4">
                                    <?php echo csrf_field(); ?>

                                    <?php if($errors->has('review')): ?>
                                        <p class="text-xs text-danger"><?php echo e($errors->first('review')); ?></p>
                                    <?php endif; ?>

                                    <div>
                                        <label for="review-rating" class="block text-xs text-muted">امتیاز شما</label>
                                        <select id="review-rating" name="rating" required
                                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                            <?php for($star = 5; $star >= 1; $star--): ?>
                                                <option value="<?php echo e($star); ?>" <?php if(old('rating') == $star): echo 'selected'; endif; ?>>
                                                    <?php echo e(\App\Support\Persian::digits($star)); ?> از ۵
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                        <?php $__errorArgs = ['rating'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <div>
                                        <label for="review-title" class="block text-xs text-muted">عنوان (اختیاری)</label>
                                        <input id="review-title" type="text" name="title" maxlength="120" value="<?php echo e(old('title')); ?>"
                                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                        <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <div>
                                        <label for="review-body" class="block text-xs text-muted">متن نظر (اختیاری)</label>
                                        <textarea id="review-body" name="body" rows="4" maxlength="2000"
                                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none"><?php echo e(old('body')); ?></textarea>
                                        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-colors hover:bg-bronze">
                                        ارسال نظر
                                    </button>

                                    <p class="text-[0.625rem] leading-5 text-muted-light">
                                        نظر شما پس از بررسی منتشر می‌شود.
                                    </p>
                                </form>
                            </details>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo e(route('login')); ?>"
                           class="mt-6 block border border-line-strong px-4 py-2.5 text-center text-sm text-ink transition-colors hover:bg-surface">
                            برای ثبت نظر وارد شوید
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        
        <?php if($related->isNotEmpty()): ?>
            <section class="mt-20 border-t border-line pt-14" aria-labelledby="related-heading">
                <?php if (isset($component)) { $__componentOriginal755230460fd16c04121658d92fbf99f7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal755230460fd16c04121658d92fbf99f7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.section-heading','data' => ['eyebrow' => 'پیشنهاد','title' => 'محصولات مرتبط']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('section-heading'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['eyebrow' => 'پیشنهاد','title' => 'محصولات مرتبط']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal755230460fd16c04121658d92fbf99f7)): ?>
<?php $attributes = $__attributesOriginal755230460fd16c04121658d92fbf99f7; ?>
<?php unset($__attributesOriginal755230460fd16c04121658d92fbf99f7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal755230460fd16c04121658d92fbf99f7)): ?>
<?php $component = $__componentOriginal755230460fd16c04121658d92fbf99f7; ?>
<?php unset($__componentOriginal755230460fd16c04121658d92fbf99f7); ?>
<?php endif; ?>
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    <?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $item]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
        <?php endif; ?>

        
        <?php if($recentlyViewed->isNotEmpty()): ?>
            <section class="mt-16 border-t border-line pt-14" aria-labelledby="recent-heading">
                <h2 id="recent-heading" class="text-title font-semibold text-ink">بازدیدهای اخیر</h2>
                <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    <?php $__currentLoopData = $recentlyViewed; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $item]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/product/show.blade.php ENDPATH**/ ?>