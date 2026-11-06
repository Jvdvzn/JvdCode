/**
 * Header behaviour: sticky scroll state, mega menu, mobile drawer, the search
 * overlay with debounced suggestions, and the cart badge.
 */
export function header(boot = {}) {
    return {
        scrolled: false,
        mobileOpen: false,
        megaOpen: null,
        searchOpen: false,
        query: '',
        suggestions: [],
        searching: false,
        searchTimer: null,
        cartCount: boot.cartCount ?? 0,

        init() {
            this.onScroll();
            window.addEventListener('scroll', () => this.onScroll(), { passive: true });

            // The drawer and the product page both announce cart changes.
            window.addEventListener('cart:updated', (event) => {
                this.cartCount = event.detail?.count ?? this.cartCount;
            });

            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    this.closeAll();
                }
            });
        },

        closeAll() {
            this.megaOpen = null;
            this.mobileOpen = false;
            this.searchOpen = false;
            this.suggestions = [];
        },

        onScroll() {
            this.scrolled = window.scrollY > 8;
        },

        openMega(key) {
            this.megaOpen = key;
        },

        closeMega() {
            this.megaOpen = null;
        },

        focusSearch() {
            this.searchOpen = true;

            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        /**
         * Suggestions come from the server; the debounce stops a fast typist
         * from firing a request per keystroke.
         */
        suggest() {
            clearTimeout(this.searchTimer);

            const term = this.query.trim();

            if (term.length < 2) {
                this.suggestions = [];

                return;
            }

            this.searchTimer = setTimeout(async () => {
                this.searching = true;

                try {
                    const response = await fetch(
                        `${window.akRoutes.suggest}?q=${encodeURIComponent(term)}`,
                        { headers: { Accept: 'application/json' } },
                    );

                    if (! response.ok) {
                        throw new Error('search failed');
                    }

                    const data = await response.json();
                    this.suggestions = data.results ?? [];
                } catch {
                    this.suggestions = [];
                } finally {
                    this.searching = false;
                }
            }, 220);
        },
    };
}
