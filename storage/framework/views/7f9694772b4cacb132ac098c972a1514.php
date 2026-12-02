<?php
    $isEdit = $product->exists;
?>

<?php $__env->startSection('title', $isEdit ? 'ویرایش محصول' : 'محصول جدید'); ?>
<?php $__env->startSection('heading', $isEdit ? $product->name : 'محصول جدید'); ?>
<?php $__env->startSection('subheading', $isEdit ? 'کد کالا: '.$product->sku : ''); ?>

<?php $__env->startSection('actions'); ?>
    <?php if($isEdit): ?>
        <a href="<?php echo e($product->path()); ?>" target="_blank" rel="noopener"
           class="border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
            مشاهده در سایت
        </a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form
        action="<?php echo e($isEdit ? route('admin.products.update', $product) : route('admin.products.store')); ?>"
        method="POST"
        enctype="multipart/form-data"
        class="grid gap-4 pb-24 xl:grid-cols-[1fr_20rem] xl:pb-0"
    >
        <?php echo csrf_field(); ?>
        <?php if($isEdit): ?>
            <?php echo method_field('PATCH'); ?>
        <?php endif; ?>

        
        <div class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">اطلاعات پایه</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs text-muted">نام محصول</label>
                        <input id="name" type="text" name="name" required value="<?php echo e(old('name', $product->name)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="slug" class="block text-xs text-muted">نشانی (slug)</label>
                        <input id="slug" type="text" name="slug" dir="ltr" value="<?php echo e(old('slug', $product->slug)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <p class="mt-1 text-[0.625rem] text-muted-light">خالی بگذارید تا خودکار ساخته شود.</p>
                    </div>

                    <div>
                        <label for="sku" class="block text-xs text-muted">کد کالا (SKU)</label>
                        <input id="sku" type="text" name="sku" required dir="ltr" value="<?php echo e(old('sku', $product->sku)); ?>"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <?php $__errorArgs = ['sku'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="category_id" class="block text-xs text-muted">دسته‌بندی</label>
                        <select id="category_id" name="category_id" required
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">انتخاب کنید</option>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($id); ?>" <?php if((string) old('category_id', $product->category_id) === (string) $id): echo 'selected'; endif; ?>>
                                    <?php echo e($label); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php $__errorArgs = ['category_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="brand_id" class="block text-xs text-muted">برند</label>
                        <select id="brand_id" name="brand_id"
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون برند</option>
                            <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($brand->id); ?>" <?php if((string) old('brand_id', $product->brand_id) === (string) $brand->id): echo 'selected'; endif; ?>>
                                    <?php echo e($brand->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div>
                        <label for="collection_id" class="block text-xs text-muted">کالکشن</label>
                        <select id="collection_id" name="collection_id"
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون کالکشن</option>
                            <?php $__currentLoopData = $collections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $collection): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($collection->id); ?>" <?php if((string) old('collection_id', $product->collection_id) === (string) $collection->id): echo 'selected'; endif; ?>>
                                    <?php echo e($collection->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="short_description" class="block text-xs text-muted">توضیح کوتاه</label>
                        <input id="short_description" type="text" name="short_description"
                               value="<?php echo e(old('short_description', $product->short_description)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-xs text-muted">توضیحات کامل</label>
                        <textarea id="description" name="description" rows="8"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm leading-7 focus:border-ink focus:outline-none"><?php echo e(old('description', $product->description)); ?></textarea>
                    </div>
                </div>
            </section>

            
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">قیمت و موجودی</h2>
                <p class="mt-1 text-[0.625rem] text-muted-light">مبالغ به تومان و بدون جداکننده وارد شوند.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="price" class="block text-xs text-muted">قیمت (تومان)</label>
                        <input id="price" type="number" name="price" required min="0" dir="ltr"
                               value="<?php echo e(old('price', $product->price)); ?>"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <?php $__errorArgs = ['price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="compare_at_price" class="block text-xs text-muted">قیمت پیش از تخفیف</label>
                        <input id="compare_at_price" type="number" name="compare_at_price" min="0" dir="ltr"
                               value="<?php echo e(old('compare_at_price', $product->compare_at_price)); ?>"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <?php $__errorArgs = ['compare_at_price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="stock" class="block text-xs text-muted">موجودی (بدون تنوع)</label>
                        <input id="stock" type="number" name="stock" required min="0" dir="ltr"
                               value="<?php echo e(old('stock', $product->stock ?? 0)); ?>"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <p class="mt-1 text-[0.625rem] text-muted-light">اگر تنوع دارید، موجودی هر تنوع جداگانه مدیریت می‌شود.</p>
                    </div>

                    <div>
                        <label for="low_stock_threshold" class="block text-xs text-muted">آستانه هشدار موجودی</label>
                        <input id="low_stock_threshold" type="number" name="low_stock_threshold" required min="0" dir="ltr"
                               value="<?php echo e(old('low_stock_threshold', $product->low_stock_threshold ?? 5)); ?>"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>
                </div>
            </section>

            
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">مشخصات</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="gender" class="block text-xs text-muted">جنسیت</label>
                        <select id="gender" name="gender" required
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <?php $__currentLoopData = $genders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($value); ?>" <?php if(old('gender', $product->gender?->value) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div>
                        <label for="frame_shape" class="block text-xs text-muted">شکل فریم</label>
                        <input id="frame_shape" type="text" name="frame_shape"
                               value="<?php echo e(old('frame_shape', $product->frame_shape)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="frame_material" class="block text-xs text-muted">جنس فریم</label>
                        <input id="frame_material" type="text" name="frame_material"
                               value="<?php echo e(old('frame_material', $product->frame_material)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="lens_type" class="block text-xs text-muted">نوع عدسی</label>
                        <input id="lens_type" type="text" name="lens_type"
                               value="<?php echo e(old('lens_type', $product->lens_type)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>
                </div>
            </section>

            
            <section class="border border-line bg-paper p-5" x-data="{ rows: <?php echo e($product->variants->count() ?: 1); ?> }">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">تنوع‌ها</h2>
                        <p class="mt-1 text-[0.625rem] text-muted-light">هر تنوع موجودی و قیمت مستقل خود را دارد.</p>
                    </div>

                    <button type="button" @click="rows++"
                            class="inline-flex items-center gap-1.5 border border-line-strong px-3 py-1.5 text-[0.6875rem] text-ink">
                        <i data-lucide="plus" class="h-3 w-3"></i>
                        افزودن
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="index in rows" :key="index">
                        <div class="grid gap-2 border border-line p-3 sm:grid-cols-5">
                            <input type="text" :name="`variants[${index}][name]`" placeholder="نام (مشکی)"
                                   class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="text" :name="`variants[${index}][sku]`" placeholder="SKU" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="number" :name="`variants[${index}][price]`" placeholder="قیمت" dir="ltr" min="0"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="number" :name="`variants[${index}][stock]`" placeholder="موجودی" dir="ltr" min="0"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="text" :name="`variants[${index}][barcode]`" placeholder="بارکد" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>
                    </template>
                </div>

                <?php if($product->variants->isNotEmpty()): ?>
                    <div class="mt-5 border-t border-line pt-4">
                        <p class="text-[0.6875rem] font-semibold text-muted">تنوع‌های موجود</p>
                        <ul class="mt-2 space-y-1.5">
                            <?php $__currentLoopData = $product->variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $variant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="flex items-center justify-between gap-3 text-xs">
                                    <span class="text-ink"><?php echo e($variant->name); ?></span>
                                    <span class="num text-muted"><?php echo e($variant->sku); ?></span>
                                    <span class="num text-ink"><?php echo e(\App\Support\Persian::digits($variant->stock)); ?> عدد</span>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </section>

            
            <section class="border border-line bg-paper p-5"
                     x-data="{
                         maxKb: <?php echo e(\App\Http\Controllers\Admin\ProductController::IMAGE_MAX_KB); ?>,
                         tooBig: [],
                         check(event) {
                             this.tooBig = [...event.target.files]
                                 .filter((file) => file.size > this.maxKb * 1024)
                                 .map((file) => file.name);
                         },
                     }">
                <h2 class="text-sm font-semibold text-ink">تصاویر</h2>
                <p class="mt-1 text-[0.6875rem] text-muted-light">
                    JPG، PNG یا WebP — حداکثر <?php echo e(intdiv(\App\Http\Controllers\Admin\ProductController::IMAGE_MAX_KB, 1024)); ?> مگابایت برای هر تصویر.
                    عکس‌های HEIC آیفون باید به JPG تبدیل شوند.
                </p>

                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                       @change="check($event)"
                       class="mt-4 block w-full text-xs file:me-3 file:min-h-11 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:text-ivory">

                <template x-if="tooBig.length">
                    <p class="mt-2 text-xs text-danger">
                        این فایل‌ها از سقف مجاز بزرگ‌ترند و ذخیره نمی‌شوند:
                        <span x-text="tooBig.join('، ')"></span>
                    </p>
                </template>

                <?php $__errorArgs = ['images'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-2 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php $__errorArgs = ['images.*'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-2 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                <?php if($product->images->isNotEmpty()): ?>
                    <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-6">
                        <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <img src="<?php echo e($image->url()); ?>" alt=""
                                 class="aspect-square bg-surface object-cover" loading="lazy">
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        
        <aside class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">انتشار</h2>

                <div class="mt-4 space-y-2.5">
                    <?php $__currentLoopData = [
                        'is_active' => ['label' => 'فعال', 'value' => $product->is_active],
                        'is_featured' => ['label' => 'ویژه', 'value' => $product->is_featured],
                        'is_new' => ['label' => 'جدید', 'value' => $product->is_new],
                        'is_best_seller' => ['label' => 'پرفروش', 'value' => $product->is_best_seller],
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $meta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="<?php echo e($field); ?>" value="1"
                                   <?php if(old($field, $meta['value'])): echo 'checked'; endif; ?>
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            <?php echo e($meta['label']); ?>

                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <button type="submit"
                        class="mt-5 w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                    <?php echo e($isEdit ? 'ذخیره تغییرات' : 'ایجاد محصول'); ?>

                </button>
            </section>

            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">سئو</h2>

                <div class="mt-4 space-y-3">
                    <div>
                        <label for="meta_title" class="block text-xs text-muted">عنوان متا</label>
                        <input id="meta_title" type="text" name="meta_title"
                               value="<?php echo e(old('meta_title', $product->meta_title)); ?>"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="meta_description" class="block text-xs text-muted">توضیح متا</label>
                        <textarea id="meta_description" name="meta_description" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none"><?php echo e(old('meta_description', $product->meta_description)); ?></textarea>
                    </div>
                </div>
            </section>

            <?php if($isEdit): ?>
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">آمار</h2>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <dt class="text-muted">بازدید</dt>
                            <dd class="num text-ink"><?php echo e(\App\Support\Persian::digits($product->view_count)); ?></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">فروش</dt>
                            <dd class="num text-ink"><?php echo e(\App\Support\Persian::digits($product->sales_count)); ?></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">امتیاز</dt>
                            <dd class="num text-ink"><?php echo e(number_format((float) $product->rating_avg, 1)); ?></dd>
                        </div>
                    </dl>
                </section>
            <?php endif; ?>
        </aside>

        
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-paper/95 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-sm xl:hidden">
            <button type="submit"
                    class="w-full bg-ink px-4 py-3 text-sm text-ivory transition-opacity hover:opacity-90">
                <?php echo e($isEdit ? 'ذخیره تغییرات' : 'ایجاد محصول'); ?>

            </button>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/products/form.blade.php ENDPATH**/ ?>