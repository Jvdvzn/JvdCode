<?php
    $image = \App\Support\Media::url($article->featured_image);
    $shareUrl = route('blog.show', $article);
    $shareText = $article->title;
    $templateView = 'blog.templates.'.$article->template;
?>

<?php $__env->startSection('content'); ?>
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-8">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="<?php echo e(route('home')); ?>" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="<?php echo e(route('blog.index')); ?>" class="hover:text-ink">مجله</a></li>
                    <?php if($article->category !== null): ?>
                        <li aria-hidden="true">/</li>
                        <li><a href="<?php echo e(route('blog.category', $article->category)); ?>" class="hover:text-ink"><?php echo e($article->category->name); ?></a></li>
                    <?php endif; ?>
                    <li aria-hidden="true">/</li>
                    <li class="line-clamp-1 text-ink"><?php echo e($article->title); ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if($preview): ?>
        <div class="border-b border-bronze/40 bg-bronze-wash">
            <div class="container-shop flex flex-wrap items-center justify-between gap-3 py-3 text-xs text-ink">
                <span>پیش‌نمایش — این صفحه برای موتورهای جست‌وجو ایندکس نمی‌شود.</span>
                <a href="<?php echo e(route('admin.articles.edit', $article)); ?>" class="text-bronze hover:underline">بازگشت به ویرایش</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="container-shop py-10 md:py-14">
        <div class="grid gap-12 lg:grid-cols-[1fr_18rem]">
            <article <?php if($preview): ?> data-preview <?php endif; ?>>
                <header class="max-w-3xl">
                    <?php if($article->category !== null): ?>
                        <a href="<?php echo e(route('blog.category', $article->category)); ?>" class="eyebrow text-bronze hover:underline">
                            <?php echo e($article->category->name); ?>

                        </a>
                    <?php endif; ?>

                    <h1 class="mt-3 text-headline font-semibold leading-tight text-ink"><?php echo e($article->title); ?></h1>

                    <?php if(filled($article->excerpt)): ?>
                        <p class="mt-4 text-sm leading-8 text-muted"><?php echo e($article->excerpt); ?></p>
                    <?php endif; ?>

                    <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 border-y border-line py-3 text-[0.6875rem] text-muted">
                        <?php if($article->author !== null): ?>
                            <span class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center bg-ivory-deep text-[0.625rem] font-semibold text-ink">
                                    <?php echo e($article->author->initials()); ?>

                                </span>
                                <span class="text-ink"><?php echo e($article->author->name); ?></span>
                            </span>
                        <?php endif; ?>
                        <?php if($article->published_at !== null): ?>
                            <span class="num"><?php echo e(\App\Support\Persian::digits($article->published_at->format('Y/m/d'))); ?></span>
                        <?php endif; ?>
                        <?php if($article->updated_at !== null && $article->published_at !== null && $article->updated_at->gt($article->published_at->copy()->addDay())): ?>
                            <span class="num">آخرین به‌روزرسانی: <?php echo e(\App\Support\Persian::digits($article->updated_at->format('Y/m/d'))); ?></span>
                        <?php endif; ?>
                        <span class="num"><?php echo e(\App\Support\Persian::digits($article->readingMinutes())); ?> دقیقه مطالعه</span>
                        <span class="num"><?php echo e(\App\Support\Persian::digits($article->view_count)); ?> بازدید</span>
                    </div>
                </header>

                <?php if(view()->exists($templateView)): ?>
                    <?php echo $__env->make($templateView, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php else: ?>
                    <?php echo $__env->make('blog.templates.standard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>

                <?php echo $__env->make('partials.faqs', [
                    'faqs' => $articleFaqs ?? collect(),
                    'faqContext' => 'article-'.$article->id,
                    'title' => 'پرسش‌های متداول این مقاله',
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <?php if(! empty($article->references)): ?>
                    <section class="mt-14 border-t border-line pt-10" aria-labelledby="references-heading">
                        <h2 id="references-heading" class="text-title font-semibold text-ink">منابع و مطالعه بیشتر</h2>
                        <ol class="mt-4 list-decimal space-y-2 ps-6 text-sm leading-7 text-ink-mute">
                            <?php $__currentLoopData = (array) $article->references; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reference): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <?php if(filled($reference['url'] ?? null)): ?>
                                        <a href="<?php echo e($reference['url']); ?>" target="_blank" rel="noopener noreferrer nofollow"
                                           class="text-bronze underline decoration-bronze/40 underline-offset-4 hover:decoration-bronze">
                                            <?php echo e($reference['title'] ?? $reference['url']); ?>

                                        </a>
                                    <?php else: ?>
                                        <?php echo e($reference['title'] ?? ''); ?>

                                    <?php endif; ?>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ol>
                    </section>
                <?php endif; ?>

                <?php if($article->tags->isNotEmpty()): ?>
                    <div class="mt-12 flex flex-wrap items-center gap-2 border-t border-line pt-6">
                        <span class="text-[0.6875rem] text-muted">برچسب‌ها:</span>
                        <?php $__currentLoopData = $article->tags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('blog.tag', $tag)); ?>"
                               class="border border-line-strong px-2.5 py-1 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">
                                <?php echo e($tag->name); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                
                <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-line pt-6">
                    <span class="text-[0.6875rem] text-muted">اشتراک‌گذاری:</span>

                    <a href="https://t.me/share/url?url=<?php echo e(urlencode($shareUrl)); ?>&text=<?php echo e(urlencode($shareText)); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">تلگرام</a>

                    <a href="https://wa.me/?text=<?php echo e(urlencode($shareText.' '.$shareUrl)); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">واتساپ</a>

                    <a href="https://twitter.com/intent/tweet?url=<?php echo e(urlencode($shareUrl)); ?>&text=<?php echo e(urlencode($shareText)); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">X</a>

                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo e(urlencode($shareUrl)); ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">لینکدین</a>

                    <button type="button"
                            onclick="navigator.clipboard.writeText('<?php echo e($shareUrl); ?>').then(() => { this.textContent = 'کپی شد'; })"
                            class="border border-line-strong px-3 py-1.5 text-[0.6875rem] text-muted transition-colors hover:border-ink hover:text-ink">
                        کپی لینک
                    </button>
                </div>

                
                <?php if($article->author !== null): ?>
                    <div class="mt-10 flex items-start gap-4 border border-line bg-paper p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-ivory-deep text-sm font-semibold text-ink">
                            <?php echo e($article->author->initials()); ?>

                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink"><?php echo e($article->author->name); ?></p>
                            <p class="mt-1 text-[0.8125rem] leading-6 text-muted">
                                نویسنده در مجله <?php echo e($storeName ?? config('app.name')); ?> — راهنمای انتخاب عینک و مراقبت از چشم.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                
                <?php if($previous !== null || $next !== null): ?>
                    <nav class="mt-10 grid gap-3 border-t border-line pt-6 sm:grid-cols-2" aria-label="مقاله‌های دیگر">
                        <?php if($previous !== null): ?>
                            <a href="<?php echo e(route('blog.show', $previous)); ?>" class="border border-line p-4 transition-colors hover:border-ink">
                                <span class="text-[0.625rem] text-muted">مقاله قبلی</span>
                                <span class="mt-1 block text-sm text-ink"><?php echo e($previous->title); ?></span>
                            </a>
                        <?php endif; ?>
                        <?php if($next !== null): ?>
                            <a href="<?php echo e(route('blog.show', $next)); ?>" class="border border-line p-4 text-end transition-colors hover:border-ink sm:col-start-2">
                                <span class="text-[0.625rem] text-muted">مقاله بعدی</span>
                                <span class="mt-1 block text-sm text-ink"><?php echo e($next->title); ?></span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </article>

            <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start" aria-label="ستون کنار مقاله">
                <?php if(($relatedProducts ?? collect())->isNotEmpty()): ?>
                    <div class="border border-line bg-paper p-5">
                        <h2 class="text-sm font-semibold text-ink">محصولات مرتبط</h2>
                        <ul class="mt-3 space-y-3">
                            <?php $__currentLoopData = $relatedProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <a href="<?php echo e(route('product.show', $product)); ?>" class="flex items-center gap-3 group">
                                        <img src="<?php echo e($product->thumbnailUrl()); ?>" alt="<?php echo e($product->name); ?>"
                                             loading="lazy" decoding="async"
                                             class="h-14 w-14 shrink-0 border border-line bg-surface object-cover">
                                        <span class="min-w-0">
                                            <span class="block truncate text-[0.8125rem] text-ink group-hover:text-bronze"><?php echo e($product->name); ?></span>
                                            <span class="num mt-0.5 block text-[0.625rem] text-muted"><?php echo e(\App\Support\Money::format((int) $product->price)); ?> تومان</span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                        <a href="<?php echo e(route('catalog.index')); ?>" class="mt-3 block text-[0.625rem] text-bronze hover:underline">مشاهده همه محصولات</a>
                    </div>
                <?php endif; ?>

                <?php if($related->isNotEmpty()): ?>
                    <div class="border border-line bg-paper p-5">
                        <h2 class="text-sm font-semibold text-ink">مقالات مرتبط</h2>
                        <ul class="mt-3 space-y-3">
                            <?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <a href="<?php echo e(route('blog.show', $item)); ?>" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                                        <?php echo e($item->title); ?>

                                    </a>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php echo $__env->make('blog.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </aside>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/blog/show.blade.php ENDPATH**/ ?>