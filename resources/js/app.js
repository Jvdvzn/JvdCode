import Alpine from 'alpinejs';
import { initEditorialMotion } from './motion';
import { initErrorMonitor } from './error-monitor';
import { initCarousels } from './carousels';
import { initIcons } from './icons';
import { adminShell } from './alpine/admin';
import { cartDrawer } from './alpine/cart';
import { header } from './alpine/header';
import { productDetail } from './alpine/product';
import { toasts } from './alpine/toasts';

/*
 * Alpine stores for the interactive parts of the storefront. Each one keeps
 * its state local to the component so nothing leaks across pages.
 */
Alpine.data('header', header);
Alpine.data('adminShell', adminShell);
Alpine.data('cartDrawer', cartDrawer);
Alpine.data('productDetail', productDetail);
Alpine.data('toasts', toasts);

Alpine.magic('money', () => (value) => new Intl.NumberFormat('fa-IR').format(Number(value) || 0));

window.Alpine = Alpine;
Alpine.start();

initIcons();
initCarousels();
initEditorialMotion();

// Frontend error reporting: installs the listeners once, then posts sanitised
// payloads to the monitoring endpoint. It never changes page behaviour.
initErrorMonitor();

// The 3D hero pulls in Three.js, so it is loaded only on pages that have the
// stage — the rest of the storefront never pays for it.
if (document.querySelector('[data-hero-canvas]') !== null) {
    import('./hero-glasses').then(({ initHeroGlasses }) => initHeroGlasses());
}
