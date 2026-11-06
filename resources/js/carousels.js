import Swiper from 'swiper';
import { A11y, FreeMode, Navigation, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

/**
 * Swiper instances used by the product rails and the Instagram strip.
 *
 * RTL is handled by Swiper's own direction option rather than CSS flipping,
 * so drag direction feels native to a Persian reader.
 */
export function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((element) => {
        const slidesPerView = Number(element.dataset.slides || 4);

        new Swiper(element, {
            modules: [A11y, Navigation, Pagination, FreeMode],
            direction: 'horizontal',
            slidesPerView: 1.2,
            spaceBetween: 16,
            grabCursor: true,
            watchOverflow: true,
            freeMode: { enabled: true, sticky: true },
            navigation: {
                nextEl: element.parentElement?.querySelector('[data-carousel-next]'),
                prevEl: element.parentElement?.querySelector('[data-carousel-prev]'),
            },
            pagination: {
                el: element.parentElement?.querySelector('[data-carousel-pagination]'),
                clickable: true,
            },
            breakpoints: {
                640: { slidesPerView: 2.2, spaceBetween: 20 },
                900: { slidesPerView: 3, spaceBetween: 24 },
                1200: { slidesPerView: Math.min(slidesPerView, 4), spaceBetween: 28 },
            },
        });
    });
}
