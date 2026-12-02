/**
 * Header behaviour: sticky scroll state, mega menu, mobile drawer, the search
 * overlay with debounced suggestions, and the cart badge.
 *
 * The drawer and the search overlay are teleported to <body>, so they own their
 * own focus handling here: opening moves focus inside, Escape and the close
 * button return it to the control that opened it, and Tab is kept inside the
 * panel while it is open. Background scrolling is locked while either layer is
 * open, because both cover the viewport on phones.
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

        /** Element that had focus before a layer opened, restored on close. */
        lastTrigger: null,
        scrollLocked: false,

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

            // Restored from the back/forward cache: start closed, unlocked.
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.closeAll();
                }
            });
        },

        closeAll() {
            const hadLayer = this.mobileOpen || this.searchOpen;

            this.megaOpen = null;
            this.closeMobile(false);
            this.closeSearch(false);
            this.suggestions = [];

            // Escape should hand focus back to the control that opened the layer.
            if (hadLayer) {
                this.$nextTick(() => this.lastTrigger?.focus?.());
            }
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

        /* ----------------------------------------------------------------
         | Mobile drawer
         | ---------------------------------------------------------------- */

        openMobile(trigger = null) {
            this.megaOpen = null;
            this.lastTrigger = trigger ?? document.activeElement;
            this.mobileOpen = true;
            this.lockScroll();

            this.$nextTick(() => this.$refs.mobileClose?.focus());
        },

        closeMobile(restoreFocus = true) {
            if (! this.mobileOpen) {
                return;
            }

            this.mobileOpen = false;
            this.unlockScroll();

            if (restoreFocus) {
                this.$nextTick(() => this.lastTrigger?.focus?.());
            }
        },

        /* ----------------------------------------------------------------
         | Search overlay
         | ---------------------------------------------------------------- */

        openSearch(trigger = null) {
            this.megaOpen = null;
            this.lastTrigger = trigger ?? document.activeElement;
            this.searchOpen = true;
            this.lockScroll();

            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        closeSearch(restoreFocus = true) {
            if (! this.searchOpen) {
                return;
            }

            this.searchOpen = false;
            this.suggestions = [];
            this.unlockScroll();

            if (restoreFocus) {
                this.$nextTick(() => this.lastTrigger?.focus?.());
            }
        },

        /* ----------------------------------------------------------------
         | Shared layer behaviour
         | ---------------------------------------------------------------- */

        /**
         * Keep Tab inside an open dialog. Only links, buttons and form fields
         * are reachable, in DOM order, wrapping at both ends.
         */
        trapFocus(event, ref) {
            const panel = this.$refs[ref];

            if (! panel) {
                return;
            }

            const focusable = [...panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            )].filter((element) => element.offsetParent !== null || element === document.activeElement);

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        /**
         * `overflow: hidden` on the root element is what actually stops the
         * page behind an overlay on iOS Safari and Android Chrome. The scrollbar
         * width is compensated so the layout does not jump on desktop.
         */
        lockScroll() {
            if (this.scrollLocked) {
                return;
            }

            const scrollbar = window.innerWidth - document.documentElement.clientWidth;

            document.documentElement.style.overflow = 'hidden';

            if (scrollbar > 0) {
                document.body.style.paddingInlineEnd = `${scrollbar}px`;
            }

            this.scrollLocked = true;
        },

        unlockScroll() {
            if (! this.scrollLocked) {
                return;
            }

            document.documentElement.style.overflow = '';
            document.body.style.paddingInlineEnd = '';
            this.scrollLocked = false;
        },

        /* ----------------------------------------------------------------
         | Search suggestions
         | ---------------------------------------------------------------- */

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
