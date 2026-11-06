<?php $__env->startSection('title', 'پرداخت | '.config('app.name')); ?>

<?php
    $default = $defaultAddress;
?>

<?php $__env->startSection('content'); ?>
    <div class="container-shop py-12">
        <h1 class="text-headline font-semibold text-ink">تکمیل سفارش</h1>

        <form
            action="<?php echo e(route('checkout.place')); ?>"
            method="POST"
            class="mt-10"
            x-data='{
                method: <?php echo json_encode(array_key_first($shippingMethods), 15, 512) ?>,
                fees: <?php echo json_encode(collect($shippingMethods)->map->applied_fee, 15, 512) ?>,
                base: <?php echo e(max(0, $subtotal - $discount)); ?>

            }'
        >
            <?php echo csrf_field(); ?>

            <div class="grid gap-10 lg:grid-cols-[1fr_22rem]">

                
                <div class="space-y-10">
                    <section aria-labelledby="contact-heading">
                        <h2 id="contact-heading" class="text-sm font-semibold tracking-wide text-ink">اطلاعات تماس</h2>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="email" class="block text-xs text-muted">ایمیل</label>
                                <input id="email" type="email" name="email" required dir="ltr"
                                       value="<?php echo e(old('email', auth()->user()?->email)); ?>"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label for="phone" class="block text-xs text-muted">شماره موبایل</label>
                                <input id="phone" type="tel" name="phone" required dir="ltr" inputmode="numeric"
                                       value="<?php echo e(old('phone', auth()->user()?->phone)); ?>" placeholder="09xxxxxxxxx"
                                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="address-heading">
                        <h2 id="address-heading" class="text-sm font-semibold tracking-wide text-ink">آدرس تحویل</h2>

                        <?php if($addresses->isNotEmpty()): ?>
                            <div class="mt-4 space-y-2">
                                <?php $__currentLoopData = $addresses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $address): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $addressPayload = [
                                            'first_name' => $address->first_name,
                                            'last_name' => $address->last_name,
                                            'phone' => $address->phone,
                                            'province' => $address->province,
                                            'city' => $address->city,
                                            'postal_code' => $address->postal_code,
                                            'address' => $address->address,
                                        ];
                                    ?>

                                    <label class="flex cursor-pointer items-start gap-3 border border-line-strong bg-paper p-4 transition-colors hover:border-ink">
                                        <input type="radio" name="saved_address" value="<?php echo e($address->id); ?>" class="mt-1 h-3.5 w-3.5 text-ink focus:ring-0"
                                               data-address="<?php echo e(json_encode($addressPayload, JSON_UNESCAPED_UNICODE)); ?>"
                                               <?php if($default && $default->id === $address->id): echo 'checked'; endif; ?>>
                                        <span class="text-xs leading-relaxed text-ink-mute"><?php echo e($address->formatted()); ?></span>
                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="first_name" class="block text-xs text-muted">نام</label>
                                <input id="first_name" type="text" name="first_name" required
                                       value="<?php echo e(old('first_name', $default?->first_name ?? auth()->user()?->name)); ?>"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['first_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label for="last_name" class="block text-xs text-muted">نام خانوادگی</label>
                                <input id="last_name" type="text" name="last_name"
                                       value="<?php echo e(old('last_name', $default?->last_name)); ?>"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['last_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label for="province" class="block text-xs text-muted">استان</label>
                                <select id="province" name="province" required
                                        class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                    <option value="">انتخاب کنید</option>
                                    <?php $__currentLoopData = $provinces; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($value); ?>" <?php if(old('province', $default?->province) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php $__errorArgs = ['province'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label for="city" class="block text-xs text-muted">شهر</label>
                                <input id="city" type="text" name="city" required
                                       value="<?php echo e(old('city', $default?->city)); ?>"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="block text-xs text-muted">نشانی کامل</label>
                                <textarea id="address" name="address" rows="3" required
                                          class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none"><?php echo e(old('address', $default?->address)); ?></textarea>
                                <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div>
                                <label for="postal_code" class="block text-xs text-muted">کد پستی (اختیاری)</label>
                                <input id="postal_code" type="text" name="postal_code" dir="ltr" inputmode="numeric"
                                       value="<?php echo e(old('postal_code', $default?->postal_code)); ?>"
                                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                <?php $__errorArgs = ['postal_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="shipping-heading">
                        <h2 id="shipping-heading" class="text-sm font-semibold tracking-wide text-ink">روش ارسال</h2>

                        <div class="mt-4 space-y-2">
                            <?php $__currentLoopData = $shippingMethods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label class="flex cursor-pointer items-center justify-between gap-3 border p-4 transition-colors"
                                       :class="method === '<?php echo e($key); ?>' ? 'border-ink bg-surface' : 'border-line-strong hover:border-ink'">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="shipping_method" value="<?php echo e($key); ?>" x-model="method" required
                                               class="h-3.5 w-3.5 text-ink focus:ring-0">
                                        <span>
                                            <span class="block text-sm text-ink"><?php echo e($method['label']); ?></span>
                                            <?php if(! empty($method['eta'])): ?>
                                                <span class="mt-0.5 block text-[0.6875rem] text-muted"><?php echo e($method['eta']); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </span>

                                    <span class="num text-sm text-ink-mute">
                                        <?php if($method['applied_fee'] === 0): ?>
                                            رایگان
                                        <?php else: ?>
                                            <?php echo e(\App\Support\Money::format($method['applied_fee'])); ?>

                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>

                        <?php $__errorArgs = ['shipping_method'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-2 text-xs text-danger"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </section>

                    <section aria-labelledby="note-heading">
                        <h2 id="note-heading" class="text-sm font-semibold tracking-wide text-ink">یادداشت سفارش (اختیاری)</h2>
                        <textarea name="customer_note" rows="3"
                                  class="mt-3 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none"><?php echo e(old('customer_note')); ?></textarea>
                    </section>
                </div>

                
                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="border border-line bg-paper p-6">
                        <h2 class="text-sm font-semibold tracking-wide text-ink">سفارش شما</h2>

                        <ul class="mt-4 max-h-64 space-y-3 overflow-y-auto">
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="flex items-center gap-3">
                                    <img src="<?php echo e($item->product?->thumbnailUrl() ?? asset('images/placeholder-product.svg')); ?>"
                                         alt="" class="h-14 w-12 shrink-0 bg-surface object-cover">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs text-ink"><?php echo e($item->product?->name); ?></p>
                                        <p class="num mt-0.5 text-[0.6875rem] text-muted">
                                            <?php echo e(\App\Support\Persian::digits($item->quantity)); ?> ×
                                            <?php echo e(\App\Support\Money::format($item->product?->priceFor($item->variant) ?? 0)); ?>

                                        </p>
                                    </div>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>

                        <dl class="mt-5 space-y-2.5 border-t border-line pt-5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">جمع کالاها</dt>
                                <dd class="num text-ink"><?php echo e(\App\Support\Money::format($subtotal)); ?></dd>
                            </div>

                            <?php if($discount > 0): ?>
                                <div class="flex justify-between">
                                    <dt class="text-muted">تخفیف</dt>
                                    <dd class="num text-success">− <?php echo e(\App\Support\Money::format($discount)); ?></dd>
                                </div>
                            <?php endif; ?>

                            <div class="flex justify-between">
                                <dt class="text-muted">ارسال</dt>
                                <dd class="num text-ink"
                                    x-text="fees[method] === 0 ? 'رایگان' : new Intl.NumberFormat('fa-IR').format(fees[method])"></dd>
                            </div>

                            <div class="flex justify-between border-t border-line pt-2.5">
                                <dt class="font-medium text-ink">مبلغ قابل پرداخت</dt>
                                <dd class="num font-semibold text-ink"
                                    x-text="new Intl.NumberFormat('fa-IR').format(base + (fees[method] ?? 0))"></dd>
                            </div>
                        </dl>

                        <input type="hidden" name="coupon_code" value="<?php echo e($coupon?->code); ?>">

                        <?php $__errorArgs = ['checkout'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="mt-3 border border-danger/30 bg-danger-wash px-3 py-2 text-xs text-danger"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                        <button type="submit"
                                class="mt-5 block w-full bg-ink px-6 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ثبت سفارش و پرداخت
                        </button>

                        <p class="mt-3 text-[0.6875rem] leading-relaxed text-muted-light">
                            با ثبت سفارش، مبلغ نهایی به‌صورت سرور محاسبه و به درگاه بانکی هدایت می‌شوید.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
    </div>

    <?php $__env->startPush('scripts'); ?>
        <script>
            // Copy a saved address into the form fields when it is selected.
            document.querySelectorAll('input[name="saved_address"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    const data = JSON.parse(radio.dataset.address || '{}');

                    Object.entries(data).forEach(([key, value]) => {
                        const field = document.querySelector(`[name="${key}"]`);

                        if (field && value !== null) {
                            field.value = value;
                        }
                    });
                });
            });
        </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/checkout/show.blade.php ENDPATH**/ ?>