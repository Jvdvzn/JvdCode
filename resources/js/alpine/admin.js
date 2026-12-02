/**
 * Admin shell: the collapsible desktop sidebar and the mobile navigation
 * drawer.
 *
 * The sidebar is anchored to the inline start edge, which is the right edge in
 * this RTL panel, so the closed drawer has to be pushed towards the inline end
 * (`translate-x-full`) — the inverse of the storefront drawer's direction.
 * Because it covers the viewport on phones the page behind it is locked,
 * Escape closes it, Tab stays inside it and focus returns to the hamburger it
 * was opened from.
 */
export function adminShell() {
    return {
        collapsed: false,
        mobileOpen: false,

        /** Element that had focus before the drawer opened, restored on close. */
        lastTrigger: null,
        scrollLocked: false,

        init() {
            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    this.closeNav();
                }
            });

            // Restored from the back/forward cache: start closed and unlocked.
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.closeNav(false);
                }
            });

            // Growing past the `lg` breakpoint hands navigation back to the
            // always-visible sidebar, so the drawer state must not linger.
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024 && this.mobileOpen) {
                    this.closeNav(false);
                }
            }, { passive: true });
        },

        toggleCollapsed() {
            this.collapsed = ! this.collapsed;
        },

        /* ----------------------------------------------------------------
         | Mobile navigation drawer
         | ---------------------------------------------------------------- */

        openNav(trigger = null) {
            this.lastTrigger = trigger ?? document.activeElement;
            this.mobileOpen = true;
            this.lockScroll();

            this.$nextTick(() => this.$refs.navClose?.focus());
        },

        closeNav(restoreFocus = true) {
            if (! this.mobileOpen) {
                return;
            }

            this.mobileOpen = false;
            this.unlockScroll();

            if (restoreFocus) {
                this.$nextTick(() => this.lastTrigger?.focus?.());
            }
        },

        /** Keep Tab inside the open drawer, wrapping at both ends. */
        trapFocus(event) {
            const panel = this.$refs.sidebar;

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
    };
}
