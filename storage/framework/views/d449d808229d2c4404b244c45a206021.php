<div
    x-data="cartDrawer"
    @cart:open.window="show()"
    class="fixed inset-0 z-[80]"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-label="سبد خرید"
>
    <div class="absolute inset-0 bg-ink/40" @click="hide()"></div>

    <aside
        x-ref="panel"
        tabindex="-1"
        x-show="open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="absolute inset-y-0 end-0 flex w-full max-w-md flex-col bg-paper focus:outline-none"
    >
        <header class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 class="text-sm font-semibold tracking-wide text-ink">سبد خرید</h2>
            <button type="button" @click="hide()" aria-label="بستن سبد" class="p-1 text-muted hover:text-ink">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto px-5">
            <div x-show="loading" class="py-10 text-center text-sm text-muted">بارگذاری…</div>

            <p x-show="error" x-text="error" class="py-6 text-sm text-danger"></p>

            <template x-if="!loading && items.length === 0">
                <div class="py-16 text-center">
                    <p class="text-sm text-muted">سبد خرید شما خالی است.</p>
                    <a href="<?php echo e(route('catalog.index')); ?>"
                       class="mt-4 inline-block text-sm text-bronze link-underline hover:link-underline-active">
                        مشاهده محصولات
                    </a>
                </div>
            </template>

            <ul class="divide-y divide-line">
                <template x-for="item in items" :key="item.id">
                    <li class="flex gap-4 py-4">
                        <a :href="item.url" class="shrink-0">
                            <img :src="item.thumb" alt="" class="h-20 w-20 bg-surface object-cover" loading="lazy">
                        </a>
                        <div class="min-w-0 flex-1">
                            <a :href="item.url" class="block truncate text-sm text-ink" x-text="item.name"></a>
                            <p x-show="item.variant" class="mt-0.5 text-xs text-muted" x-text="item.variant"></p>
                            <p class="num mt-2 text-sm text-ink-mute">
                                <span x-text="item.unit_price_formatted"></span>
                                <span class="text-xs text-muted">×</span>
                                <span x-text="item.quantity"></span>
                            </p>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <footer class="border-t border-line px-5 py-4">
            <div class="flex items-center justify-between text-sm">
                <span class="text-muted">جمع سبد</span>
                <span class="num font-semibold text-ink" x-text="new Intl.NumberFormat('fa-IR').format(subtotal)"></span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <a href="<?php echo e(route('cart.index')); ?>"
                   class="border border-line-strong px-4 py-3 text-center text-sm text-ink transition-colors hover:bg-surface">
                    مشاهده سبد
                </a>
                <a href="<?php echo e(route('checkout.show')); ?>"
                   class="bg-ink px-4 py-3 text-center text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                    پرداخت
                </a>
            </div>
        </footer>
    </aside>
</div>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/cart-drawer.blade.php ENDPATH**/ ?>