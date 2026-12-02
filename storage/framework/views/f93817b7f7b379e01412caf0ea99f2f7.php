<?php $__env->startSection('title', $article->exists ? 'ویرایش نوشته' : 'نوشته جدید'); ?>
<?php $__env->startSection('heading', $article->exists ? 'ویرایش نوشته' : 'نوشته جدید'); ?>
<?php $__env->startSection('subheading', $article->exists ? $article->title : 'ایجاد مقاله در مجله'); ?>

<?php $__env->startSection('actions'); ?>
    <?php if($article->exists): ?>
        <a href="<?php echo e(route('admin.articles.preview', $article)); ?>" target="_blank" rel="noopener"
           class="border border-line-strong px-3 py-2 text-[0.6875rem] text-muted hover:border-ink hover:text-ink">
            پیش‌نمایش
        </a>
        <?php if($article->isPublished()): ?>
            <a href="<?php echo e(route('blog.show', $article)); ?>" target="_blank" rel="noopener"
               class="border border-line-strong px-3 py-2 text-[0.6875rem] text-muted hover:border-ink hover:text-ink">
                مشاهده در سایت
            </a>
        <?php endif; ?>
    <?php endif; ?>
    <a href="<?php echo e(route('admin.articles.index')); ?>" class="text-[0.6875rem] text-muted hover:text-ink">بازگشت به فهرست</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form id="article-form"
          action="<?php echo e($article->exists ? route('admin.articles.update', $article) : route('admin.articles.store')); ?>"
          method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <?php if($article->exists): ?>
            <?php echo method_field('PATCH'); ?>
        <?php endif; ?>

        <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
            <div class="space-y-4">
                
                <div class="border border-line bg-paper p-5">
                    <label for="title" class="block text-[0.6875rem] text-muted">عنوان</label>
                    <input id="title" type="text" name="title" required maxlength="180"
                           value="<?php echo e(old('title', $article->title)); ?>" autocomplete="off"
                           class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-lg font-semibold text-ink focus:border-ink focus:outline-none">

                    <?php if($assistantReady): ?>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                            <button type="button" id="ai-draft-button" data-url="<?php echo e(route('admin.articles.ai-draft')); ?>"
                                    class="border border-bronze/50 px-3 py-1.5 text-[0.6875rem] text-bronze hover:bg-bronze-wash">
                                تولید پیش‌نویس با دستیار هوشمند
                            </button>
                            <span class="text-[0.625rem] text-muted">پیش‌نویس خودکار ذخیره یا منتشر نمی‌شود؛ متن را بازبینی کنید.</span>
                        </div>
                        <div id="ai-draft-notice" class="mt-2 hidden border border-line bg-surface px-3 py-2 text-[0.625rem] leading-6 text-muted"></div>
                        <div id="ai-draft-faqs" class="mt-2 hidden border border-line bg-surface px-3 py-2 text-[0.625rem] leading-6 text-ink-mute"></div>
                    <?php endif; ?>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">نشانی (slug)</span>
                            <input id="article-slug" type="text" name="slug" dir="ltr" maxlength="190"
                                   value="<?php echo e(old('slug', $article->slug)); ?>"
                                   class="num mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-xs text-ink focus:border-ink focus:outline-none">
                            <button type="button" id="slug-suggest"
                                    class="mt-1 text-[0.625rem] text-bronze hover:underline">
                                پیشنهاد نشانی از عنوان
                            </button>
                            <span class="mt-1 block text-[0.625rem] text-muted-light">خالی بگذارید تا از عنوان ساخته شود. نمونه: <span class="num">/blog/<?php echo e($article->slug ?: 'my-article'); ?></span></span>
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">خلاصه (برای کارت‌ها و توضیح متا)</span>
                            <textarea name="excerpt" rows="2" maxlength="500"
                                      class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 text-ink focus:border-ink focus:outline-none"><?php echo e(old('excerpt', $article->excerpt)); ?></textarea>
                        </label>
                    </div>
                </div>

                
                <div class="border border-line bg-paper">
                    <div class="flex flex-wrap items-center gap-1 border-b border-line px-3 py-2">
                        <span class="me-2 text-[0.6875rem] font-medium text-ink">متن نوشته</span>

                        <button type="button" data-editor-command="bold" title="درشت" class="h-7 w-7 text-xs text-muted hover:bg-surface hover:text-ink">B</button>
                        <button type="button" data-editor-command="italic" title="کج" class="h-7 w-7 text-xs italic text-muted hover:bg-surface hover:text-ink">I</button>
                        <button type="button" data-editor-command="underline" title="زیرخط" class="h-7 w-7 text-xs text-muted hover:bg-surface hover:text-ink">U</button>
                        <span class="mx-1 h-4 w-px bg-line"></span>
                        <button type="button" data-editor-command="h2" title="سرتیتر" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">H2</button>
                        <button type="button" data-editor-command="h3" title="زیرتیتر" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">H3</button>
                        <button type="button" data-editor-command="paragraph" title="پاراگراف" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">¶</button>
                        <span class="mx-1 h-4 w-px bg-line"></span>
                        <button type="button" data-editor-command="ul" title="فهرست نقطه‌ای" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">• فهرست</button>
                        <button type="button" data-editor-command="ol" title="فهرست شماره‌دار" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">1. فهرست</button>
                        <button type="button" data-editor-command="quote" title="نقل قول" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">«»</button>
                        <span class="mx-1 h-4 w-px bg-line"></span>
                        <button type="button" data-editor-command="link" title="پیوند" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">پیوند</button>
                        <button type="button" data-editor-command="image" title="درج تصویر" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">تصویر</button>
                        <button type="button" data-editor-command="table" title="درج جدول" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">جدول</button>
                        <button type="button" data-editor-command="undo" title="بازگشت" class="h-7 px-2 text-[0.6875rem] text-muted hover:bg-surface hover:text-ink">↶</button>

                        <span class="ms-auto">
                            <button type="button" id="editor-source-toggle"
                                    class="h-7 border border-line-strong px-2 text-[0.625rem] text-muted hover:border-ink hover:text-ink">
                                کد HTML
                            </button>
                        </span>
                    </div>

                    <div id="article-editor" contenteditable="true" dir="auto"
                         class="hidden min-h-[24rem] w-full px-5 py-4 text-sm leading-8 text-ink-mute focus:outline-none
                                [&_blockquote]:border-s-2 [&_blockquote]:border-ink [&_blockquote]:ps-4
                                [&_h2]:mt-6 [&_h2]:text-title [&_h2]:font-semibold [&_h2]:text-ink
                                [&_h3]:mt-5 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-ink
                                [&_img]:my-4 [&_img]:max-w-full [&_img]:border [&_img]:border-line
                                [&_li]:mt-1 [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:mt-3 [&_table]:w-full [&_td]:border [&_td]:border-line [&_td]:px-2 [&_td]:py-1 [&_th]:border [&_th]:border-line [&_th]:px-2 [&_th]:py-1 [&_ul]:list-disc [&_ul]:ps-6"></div>

                    <textarea id="article-body" name="body" rows="16" dir="ltr"
                              class="w-full border-0 bg-paper px-5 py-4 font-mono text-xs leading-6 text-ink focus:outline-none"><?php echo e(old('body', $article->body)); ?></textarea>

                    <p class="border-t border-line px-4 py-2 text-[0.625rem] text-muted-light">
                        ویرایشگر بصری به‌صورت خودکار فعال می‌شود؛ با دکمه «کد HTML» می‌توانید کد را مستقیم ویرایش کنید.
                        تگ‌های خطرناک (script، iframe ناشناس، رویدادها) هنگام ذخیره حذف می‌شوند.
                    </p>
                </div>

                
                <div class="border border-line bg-paper">
                    <div class="border-b border-line px-4 py-3">
                        <h2 class="text-sm font-semibold text-ink">بخش‌های دلخواه</h2>
                        <p class="mt-1 text-[0.625rem] text-muted">
                            برای ساختارهای تکرارشونده: تصویر، گالری، ویدیو، جدول، نکته (callout)، نقل قول و دکمه.
                        </p>
                    </div>

                    <div class="p-4">
                        <div id="article-blocks" data-initial="<?php echo e(json_encode($article->sections ?? [], JSON_UNESCAPED_UNICODE)); ?>">
                            <div id="article-blocks-list" class="space-y-3"></div>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <select id="article-blocks-type" class="h-9 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                    <option value="text">متن</option>
                                    <option value="image">تصویر</option>
                                    <option value="gallery">گالری تصاویر</option>
                                    <option value="video">ویدیو (یوتیوب/ویمئو)</option>
                                    <option value="callout">نکته</option>
                                    <option value="quote">نقل قول</option>
                                    <option value="table">جدول</option>
                                    <option value="cta">دکمه اقدام</option>
                                </select>
                                <button type="button" id="article-blocks-add"
                                        class="h-9 bg-ink px-3 text-[0.6875rem] text-ivory hover:bg-ink-soft">
                                    افزودن بخش
                                </button>
                            </div>
                        </div>

                        <textarea id="article-sections" name="sections" rows="6" dir="ltr"
                                  class="mt-3 w-full border border-line-strong bg-paper px-3 py-2 font-mono text-[0.6875rem] leading-6 text-ink focus:border-ink focus:outline-none"><?php echo e(old('sections', json_encode($article->sections ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))); ?></textarea>
                        <p class="mt-1 text-[0.625rem] text-muted-light">
                            این فیلد JSON است؛ اگر جاوااسکریپت غیرفعال باشد می‌توانید مستقیم ویرایش کنید.
                        </p>
                    </div>
                </div>

                <div class="border border-line bg-paper p-5">
                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">برچسب‌ها</span>
                        <input type="text" name="tags" value="<?php echo e(old('tags', $tagNames)); ?>"
                               placeholder="انتخاب فریم، عینک آفتابی، مراقبت"
                               class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-ink focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">با کاما جدا کنید. برچسب‌های جدید خودکار ساخته می‌شوند.</span>
                    </label>
                </div>

                <div class="border border-line bg-paper p-5">
                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">منابع و مطالعه بیشتر</span>
                        <textarea name="references" rows="4" maxlength="4000"
                                  placeholder="راهنمای انتخاب فریم | https://example.com/guide"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 font-mono text-[0.6875rem] leading-6 text-ink focus:border-ink focus:outline-none"><?php echo e(old('references', collect($article->references ?? [])->map(fn ($reference) => trim(($reference['title'] ?? '').(filled($reference['url'] ?? null) ? ' | '.$reference['url'] : '')))->implode("\n"))); ?></textarea>
                        <span class="mt-1 block text-[0.625rem] text-muted-light">هر خط یک منبع: عنوان | نشانی (اختیاری). فقط منابع معتبر و مرتبط؛ به‌صورت nofollow لینک می‌شوند.</span>
                    </label>
                </div>
            </div>

            
            <div class="space-y-4">
                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">انتشار</h2>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">وضعیت</span>
                        <select name="status" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <option value="draft" <?php if(old('status', $article->status) === 'draft'): echo 'selected'; endif; ?>>پیش‌نویس</option>
                            <option value="published" <?php if(old('status', $article->status) === 'published'): echo 'selected'; endif; ?>>منتشرشده</option>
                            <option value="scheduled" <?php if(old('status', $article->status) === 'scheduled'): echo 'selected'; endif; ?>>زمان‌بندی‌شده</option>
                        </select>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">تاریخ و ساعت انتشار</span>
                        <input type="datetime-local" name="published_at" dir="ltr"
                               value="<?php echo e(old('published_at', $article->published_at?->format('Y-m-d\TH:i'))); ?>"
                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">برای وضعیت «زمان‌بندی‌شده» الزامی است.</span>
                    </label>

                    <label class="mt-3 flex items-center gap-2 text-[0.6875rem] text-muted">
                        <input type="checkbox" name="is_featured" value="1" <?php if(old('is_featured', $article->is_featured)): echo 'checked'; endif; ?>
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        نوشته ویژه
                    </label>

                    <button type="submit" class="mt-4 w-full bg-ink px-4 py-2.5 text-[0.6875rem] text-paper hover:bg-ink-soft">
                        <?php echo e($article->exists ? 'ذخیره تغییرات' : 'ذخیره نوشته'); ?>

                    </button>

                    <?php if($article->exists): ?>
                        <p class="mt-2 text-center text-[0.625rem] text-muted-light">
                            آخرین ویرایش: <span class="num"><?php echo e(\App\Support\Persian::digits($article->updated_at?->format('Y/m/d H:i') ?? '—')); ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">سازمان‌دهی</h2>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">دسته‌بندی</span>
                        <select name="article_category_id" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <option value="">بدون دسته</option>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($category->id); ?>" <?php if((int) old('article_category_id', $article->article_category_id) === $category->id): echo 'selected'; endif; ?>>
                                    <?php echo e($category->parent_id !== null ? '— ' : ''); ?><?php echo e($category->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">نویسنده</span>
                        <select name="user_id" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <?php $__currentLoopData = $authors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $author): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($author->id); ?>" <?php if((int) old('user_id', $article->user_id) === $author->id): echo 'selected'; endif; ?>><?php echo e($author->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">قالب نمایش</span>
                        <select name="template" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($value); ?>" <?php if(old('template', $article->template) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <span class="mt-1 block text-[0.625rem] text-muted-light">قالب‌های سفارشی از پوشه blog/templates خوانده می‌شوند.</span>
                    </label>
                </div>

                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">تصویر شاخص</h2>

                    <?php if(\App\Support\Media::url($article->featured_image) !== null): ?>
                        <img src="<?php echo e(\App\Support\Media::url($article->featured_image)); ?>" alt="<?php echo e($article->title); ?>"
                             class="mt-3 aspect-video w-full border border-line object-cover">
                    <?php endif; ?>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">بارگذاری تصویر</span>
                        <input type="file" name="featured_image_file" accept="image/jpeg,image/png,image/webp"
                               class="mt-1 w-full text-[0.6875rem] text-muted file:me-2 file:border file:border-line-strong file:bg-paper file:px-2 file:py-1 file:text-[0.6875rem]">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">JPG، PNG یا WebP، حداکثر ۴ مگابایت.</span>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">یا نشانی تصویر</span>
                        <input type="text" name="featured_image" dir="ltr" value="<?php echo e(old('featured_image', $article->featured_image)); ?>"
                               placeholder="/storage/articles/..."
                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                    </label>
                </div>

                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">سئوی نوشته</h2>
                    <p class="mt-1 text-[0.625rem] text-muted">این مقادیر روی تنظیمات خودکار اولویت دارند.</p>

                    <div class="mt-3 border border-line bg-surface p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[0.6875rem] text-muted">وضعیت سئو</span>
                            <span class="num text-[0.6875rem] font-semibold <?php echo e($seoReport['score'] >= 65 ? 'text-success' : ($seoReport['score'] >= 40 ? 'text-bronze' : 'text-danger')); ?>">
                                <?php echo e(\App\Support\Persian::digits($seoReport['score'])); ?>٪ · <?php echo e($seoReport['label']); ?>

                            </span>
                        </div>

                        <div class="mt-2 h-1 w-full bg-line">
                            <div class="h-1 <?php echo e($seoReport['score'] >= 65 ? 'bg-success' : ($seoReport['score'] >= 40 ? 'bg-bronze' : 'bg-danger')); ?>"
                                 style="width: <?php echo e(max(2, $seoReport['score'])); ?>%"></div>
                        </div>

                        <ul class="mt-2 space-y-1">
                            <?php $__currentLoopData = $seoReport['checks']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $check): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="text-[0.625rem] leading-5 <?php echo e($check['status'] === 'ok' ? 'text-success' : ($check['status'] === 'fail' ? 'text-danger' : 'text-bronze')); ?>">
                                    <?php echo e($check['label']); ?>: <?php echo e($check['message']); ?>

                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>

                        <?php if(! $article->exists): ?>
                            <p class="mt-2 text-[0.625rem] text-muted-light">
                                برخی بررسی‌ها (نشانی، تصویر و متن) پس از اولین ذخیره کامل می‌شوند.
                            </p>
                        <?php endif; ?>
                    </div>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">کلمه کلیدی تمرکز</span>
                        <input type="text" name="seo_focus_keyword" maxlength="80"
                               value="<?php echo e(old('seo_focus_keyword', $seoEntry?->focus_keyword)); ?>"
                               placeholder="مثلاً: انتخاب فریم عینک"
                               class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">بررسی می‌شود که این عبارت در عنوان، توضیح متا و متن مقاله آمده باشد.</span>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">عنوان سئو</span>
                        <input type="text" name="seo_title" maxlength="120" value="<?php echo e(old('seo_title', $seoEntry?->title)); ?>"
                               data-seo-counter="seo-title-count"
                               class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">
                            <span id="seo-title-count" class="num"><?php echo e(\App\Support\Persian::digits(mb_strlen((string) old('seo_title', $seoEntry?->title)))); ?></span> کاراکتر (پیشنهاد: ۳۰ تا ۶۰)
                        </span>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">توضیح متا</span>
                        <textarea name="seo_description" rows="3" maxlength="320" data-seo-counter="seo-description-count"
                                  class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none"><?php echo e(old('seo_description', $seoEntry?->description)); ?></textarea>
                        <span class="mt-1 block text-[0.625rem] text-muted-light">
                            <span id="seo-description-count" class="num"><?php echo e(\App\Support\Persian::digits(mb_strlen((string) old('seo_description', $seoEntry?->description)))); ?></span> کاراکتر (پیشنهاد: ۱۲۰ تا ۱۶۰)
                        </span>
                    </label>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">عنوان Open Graph</span>
                            <input type="text" name="seo_og_title" maxlength="120"
                                   value="<?php echo e(old('seo_og_title', $seoEntry?->og_title)); ?>"
                                   class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">کارت توییتر</span>
                            <select name="seo_twitter_card" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                <option value="summary_large_image" <?php if(old('seo_twitter_card', $seoEntry?->twitter_card) === 'summary_large_image'): echo 'selected'; endif; ?>>summary_large_image</option>
                                <option value="summary" <?php if(old('seo_twitter_card', $seoEntry?->twitter_card) === 'summary'): echo 'selected'; endif; ?>>summary</option>
                            </select>
                        </label>
                    </div>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">توضیح Open Graph</span>
                        <textarea name="seo_og_description" rows="2" maxlength="320"
                                  class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none"><?php echo e(old('seo_og_description', $seoEntry?->og_description)); ?></textarea>
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">کنونیکال</span>
                        <input type="url" name="seo_canonical" dir="ltr" value="<?php echo e(old('seo_canonical', $seoEntry?->canonical)); ?>"
                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">تصویر اشتراک‌گذاری (OG)</span>
                        <input type="text" name="seo_og_image" dir="ltr" value="<?php echo e(old('seo_og_image', $seoEntry?->og_image)); ?>"
                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                    </label>

                    <label class="mt-3 block">
                        <span class="text-[0.6875rem] text-muted">نوع داده ساختاریافته</span>
                        <select name="seo_schema_type" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                            <option value="">خودکار (BlogPosting)</option>
                            <?php $__currentLoopData = ['Article', 'BlogPosting', 'NewsArticle']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($type); ?>" <?php if(old('seo_schema_type', $seoEntry?->schema_type) === $type): echo 'selected'; endif; ?>><?php echo e($type); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 text-[0.625rem] text-muted">
                            <input type="hidden" name="seo_robots_index" value="0">
                            <input type="checkbox" name="seo_robots_index" value="1"
                                   <?php if((bool) old('seo_robots_index', $seoEntry?->robots_index ?? true)): echo 'checked'; endif; ?>
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            index
                        </label>
                        <label class="flex items-center gap-2 text-[0.625rem] text-muted">
                            <input type="hidden" name="seo_robots_follow" value="0">
                            <input type="checkbox" name="seo_robots_follow" value="1"
                                   <?php if((bool) old('seo_robots_follow', $seoEntry?->robots_follow ?? true)): echo 'checked'; endif; ?>
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            follow
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <?php if($article->exists): ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $article)): ?>
            <div class="mt-4 flex flex-col gap-3 border border-line bg-paper p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-ink">حذف نوشته</p>
                    <p class="mt-1 text-[0.625rem] text-muted">نوشته به‌صورت نرم حذف می‌شود و از سایت و نقشه سایت خارج می‌گردد.</p>
                </div>

                <form action="<?php echo e(route('admin.articles.destroy', $article)); ?>" method="POST"
                      onsubmit="return confirm('این نوشته حذف شود؟')">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="border border-danger/40 px-4 py-2 text-[0.6875rem] text-danger hover:bg-danger-wash">
                        حذف نوشته
                    </button>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/admin-article.js'); ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/articles/form.blade.php ENDPATH**/ ?>