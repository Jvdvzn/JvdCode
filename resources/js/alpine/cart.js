/**
 * Cart drawer.
 *
 * All mutations go through the server so prices, stock and totals are never
 * calculated in the browser. The drawer re-reads the returned summary.
 */
export function cartDrawer() {
    return {
        open: false,
        count: window.akBoot?.cartCount ?? 0,
        subtotal: window.akBoot?.cartSubtotal ?? 0,
        items: [],
        loading: false,
        error: null,

        init() {
            window.addEventListener('cart:updated', (event) => {
                this.count = event.detail.count ?? this.count;
                this.subtotal = event.detail.subtotal ?? this.subtotal;

                if (this.open) {
                    this.refresh();
                }
            });
        },

        show() {
            this.open = true;
            this.refresh();

            // The drawer covers the viewport on phones: stop the page behind it.
            document.documentElement.style.overflow = 'hidden';

            this.$nextTick(() => this.$refs.panel?.focus());
        },

        hide() {
            this.open = false;
            document.documentElement.style.overflow = '';
        },

        async refresh() {
            this.loading = true;
            this.error = null;

            try {
                const response = await fetch(window.akRoutes.cartDrawer, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('unavailable');
                }

                const data = await response.json();
                this.items = data.items ?? [];
                this.count = data.count ?? 0;
                this.subtotal = data.subtotal ?? 0;
            } catch {
                this.error = 'دریافت سبد خرید ممکن نشد.';
            } finally {
                this.loading = false;
            }
        },

        async add(productId, variantId, quantity = 1) {
            this.loading = true;
            this.error = null;

            try {
                const response = await fetch(window.akRoutes.cartAdd, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': window.akCsrf,
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        variant_id: variantId,
                        quantity,
                    }),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    this.error = data.message ?? 'افزودن به سبد ممکن نشد.';
                    window.dispatchEvent(
                        new CustomEvent('toast:push', {
                            detail: { message: this.error, tone: 'danger' },
                        }),
                    );

                    return false;
                }

                this.count = data.count;
                this.subtotal = data.subtotal;
                this.show();

                window.dispatchEvent(
                    new CustomEvent('toast:push', {
                        detail: { message: data.message, tone: 'success' },
                    }),
                );

                return true;
            } catch {
                this.error = 'خطای شبکه. لطفاً دوباره تلاش کنید.';

                return false;
            } finally {
                this.loading = false;
            }
        },
    };
}
