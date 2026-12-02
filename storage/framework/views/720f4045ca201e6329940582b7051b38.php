<?php $__env->startSection('title', 'محصولات'); ?>
<?php $__env->startSection('heading', 'محصولات'); ?>

<?php $__env->startSection('actions'); ?>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Product::class)): ?>
        <a href="<?php echo e(route('admin.products.create')); ?>"
           class="inline-flex items-center gap-2 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            محصول جدید
        </a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <?php if(session('status')): ?>
        <p class="mb-4 border border-line bg-success-wash px-4 py-3 text-xs text-success"><?php echo e(session('status')); ?></p>
    <?php endif; ?>

    <?php if($errors->has('import')): ?>
        <div class="mb-4 border border-line bg-danger-wash px-4 py-3 text-xs text-danger">
            <p class="font-semibold">برخی سطرها افزوده نشدند:</p>
            <ul class="mt-2 list-disc space-y-1 ps-5">
                <?php $__currentLoopData = $errors->get('import'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($message); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create', \App\Models\Product::class)): ?>
        <details class="mb-4 border border-line bg-paper">
            <summary class="cursor-pointer px-4 py-3 text-xs text-ink">ورود گروهی محصولات از فایل CSV</summary>

            <div class="border-t border-line p-4">
                <p class="text-xs leading-6 text-muted">
                    ستون‌ها: نام، کد کالا، قیمت (تومان)، موجودی، دسته‌بندی، برند، جنسیت، توضیح کوتاه، فعال.
                    دسته‌بندی باید از قبل ساخته شده باشد. حداکثر <?php echo e(\App\Services\ProductImportService::MAX_ROWS); ?> محصول در هر فایل.
                    <a href="<?php echo e(route('admin.products.import.template')); ?>" class="text-bronze hover:underline">دریافت فایل نمونه</a>
                </p>

                <form action="<?php echo e(route('admin.products.import')); ?>" method="POST" enctype="multipart/form-data"
                      class="mt-3 flex flex-wrap items-center gap-3">
                    <?php echo csrf_field(); ?>

                    <input type="file" name="file" accept=".csv,text/csv" required
                           class="text-xs text-muted file:me-3 file:border file:border-line-strong file:bg-paper file:px-3 file:py-1.5 file:text-xs">

                    <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                        بارگذاری
                    </button>

                    <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-xs text-danger"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </form>
            </div>
        </details>
    <?php endif; ?>

    
    <form method="GET" action="<?php echo e(route('admin.products.index')); ?>"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-48 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="<?php echo e($filters['q'] ?? ''); ?>"
                   placeholder="نام یا کد کالا"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                <?php $__currentLoopData = ['active' => 'فعال', 'inactive' => 'غیرفعال', 'out_of_stock' => 'ناموجود', 'low_stock' => 'موجودی کم']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(($filters['status'] ?? '') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div>
            <label for="category" class="block text-[0.6875rem] text-muted">دسته</label>
            <select id="category" name="category"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($category->id); ?>" <?php if((string) ($filters['category'] ?? '') === (string) $category->id): echo 'selected'; endif; ?>>
                        <?php echo e($category->name); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        <?php if(array_filter($filters ?? [])): ?>
            <a href="<?php echo e(route('admin.products.index')); ?>" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        <?php endif; ?>
    </form>

    
    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">محصول</th>
                    <th class="px-4 py-3 text-start font-normal">دسته</th>
                    <th class="px-4 py-3 text-start font-normal">قیمت</th>
                    <th class="px-4 py-3 text-start font-normal">موجودی</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="<?php echo e($product->thumbnailUrl()); ?>" alt=""
                                     class="h-10 w-8 shrink-0 bg-surface object-cover" loading="lazy">
                                <div class="min-w-0">
                                    <a href="<?php echo e(route('admin.products.edit', $product)); ?>"
                                       class="block max-w-64 truncate text-ink hover:text-bronze"><?php echo e($product->name); ?></a>
                                    <p class="num mt-0.5 text-[0.625rem] text-muted"><?php echo e($product->sku); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-muted"><?php echo e($product->category?->name ?? '—'); ?></td>
                        <td class="num px-4 py-3 text-ink"><?php echo e(\App\Support\Money::format($product->price)); ?></td>
                        <td class="num px-4 py-3 <?php echo e($product->stock <= 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-ink')); ?>">
                            <?php echo e(\App\Support\Persian::digits($product->stock)); ?>

                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] <?php echo e($product->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted'); ?>">
                                <?php echo e($product->is_active ? 'فعال' : 'غیرفعال'); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <form action="<?php echo e(route('admin.products.toggle', $product)); ?>" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="text-muted hover:text-ink" title="تغییر وضعیت">
                                        <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>

                                <form action="<?php echo e(route('admin.products.duplicate', $product)); ?>" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="text-muted hover:text-ink" title="کپی">
                                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>

                                <a href="<?php echo e($product->path()); ?>" target="_blank" rel="noopener"
                                   class="text-muted hover:text-ink" title="مشاهده">
                                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                </a>

                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $product)): ?>
                                    <form action="<?php echo e(route('admin.products.destroy', $product)); ?>" method="POST"
                                          onsubmit="return confirm('این محصول حذف شود؟')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted">محصولی یافت نشد.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($products->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/admin/products/index.blade.php ENDPATH**/ ?>