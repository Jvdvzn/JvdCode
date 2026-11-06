/**
 * Product detail: variant selection drives the displayed price, stock and the
 * quantity ceiling. The browser never computes a price — it only mirrors what
 * the server-rendered variant data says.
 */
export function productDetail(config) {
    return {
        variantId: config.defaultVariantId ?? null,
        quantity: 1,
        variants: config.variants ?? [],
        maxQuantity: config.maxQuantity ?? 1,
        adding: false,
        error: null,

        get selected() {
            if (this.variantId === null) {
                return null;
            }

            return this.variants.find((variant) => variant.id === this.variantId) ?? null;
        },

        get price() {
            return this.selected?.price ?? config.basePrice;
        },

        get compareAtPrice() {
            return this.selected?.compare_at_price ?? config.compareAtPrice;
        },

        get stock() {
            return this.selected?.stock ?? config.baseStock;
        },

        get inStock() {
            return this.stock > 0;
        },

        get discounted() {
            return this.compareAtPrice !== null && this.compareAtPrice > this.price;
        },

        get discountPercent() {
            if (! this.discounted || ! this.compareAtPrice) {
                return 0;
            }

            return Math.round(((this.compareAtPrice - this.price) / this.compareAtPrice) * 100);
        },

        get requiresVariant() {
            return this.variants.length > 0 && this.variantId === null;
        },

        select(variant) {
            this.variantId = variant.id;
            this.maxQuantity = Math.max(1, Math.min(20, variant.stock));
            this.error = null;

            if (this.quantity > this.maxQuantity) {
                this.quantity = this.maxQuantity;
            }
        },

        increment() {
            this.quantity = Math.min(this.maxQuantity, this.quantity + 1);
        },

        decrement() {
            this.quantity = Math.max(1, this.quantity - 1);
        },

        /**
         * Posts to the cart endpoint. Without JavaScript the same form submits
         * normally and the controller redirects back with a flash message.
         */
        async add(event) {
            if (this.adding) {
                return;
            }

            if (this.requiresVariant) {
                this.error = 'لطفاً رنگ/تنوع را انتخاب کنید.';
                event.preventDefault();

                return;
            }

            if (! this.inStock) {
                event.preventDefault();

                return;
            }

            // Let the browser handle the plain form submit when fetch is missing.
            if (typeof window.fetch !== 'function') {
                return;
            }

            event.preventDefault();
            this.adding = true;
            this.error = null;

            try {
                const form = event.target.closest('form') ?? event.target;
                const body = new FormData(form);
                body.set('product_id', config.productId);

                if (this.variantId !== null) {
                    body.set('variant_id', this.variantId);
                }

                body.set('quantity', this.quantity);

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': window.akCsrf,
                    },
                    body,
                });

                const data = await response.json();

                if (! response.ok || ! data.success) {
                    this.error = data.message ?? 'افزودن به سبد ممکن نشد.';

                    return;
                }

                window.dispatchEvent(
                    new CustomEvent('cart:updated', { detail: { count: data.count, subtotal: data.subtotal } }),
                );

                window.dispatchEvent(
                    new CustomEvent('toast:push', {
                        detail: { message: data.message, tone: 'success' },
                    }),
                );
            } catch {
                this.error = 'خطای شبکه. لطفاً دوباره تلاش کنید.';
            } finally {
                this.adding = false;
            }
        },
    };
}
