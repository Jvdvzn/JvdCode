/**
 * Lightweight toast stack. Other modules push into it with:
 *   window.dispatchEvent(new CustomEvent('toast:push', { detail: { message, tone } }))
 */
export function toasts() {
    return {
        items: [],

        init() {
            window.addEventListener('toast:push', (event) => this.push(event.detail));

            const flash = this.$el.dataset.flash;

            if (flash) {
                this.push({ message: flash, tone: 'success' });
            }
        },

        push({ message, tone = 'neutral' }) {
            if (! message) {
                return;
            }

            const id = Date.now() + Math.random();
            this.items.push({ id, message, tone });

            setTimeout(() => this.dismiss(id), 5000);
        },

        dismiss(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    };
}
