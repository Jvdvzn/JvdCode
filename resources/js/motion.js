import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Editorial entrance motion.
 *
 * Everything is opt-in via `data-reveal`, and the whole module bails out when
 * the visitor has asked for reduced motion — content is then simply visible,
 * because the CSS never hides it (only GSAP sets the initial state).
 */
export function initEditorialMotion() {
    if (prefersReducedMotion()) {
        document.documentElement.classList.add('motion-reduced');
        return;
    }

    const revealables = document.querySelectorAll('[data-reveal]');

    revealables.forEach((element) => {
        const delay = Number(element.dataset.revealDelay || 0);
        const distance = Number(element.dataset.revealDistance || 24);

        gsap.fromTo(
            element,
            { autoAlpha: 0, y: distance },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.9,
                delay,
                ease: 'power3.out',
                scrollTrigger: {
                    trigger: element,
                    start: 'top 88%',
                    once: true,
                },
            },
        );
    });

    // Hero copy is above the fold: animate on load, never on scroll, and keep
    // it out of the lazy-load path so LCP is not delayed.
    const hero = document.querySelector('[data-hero]');

    if (hero !== null) {
        gsap.fromTo(
            hero.querySelectorAll('[data-hero-line]'),
            { autoAlpha: 0, y: 32 },
            {
                autoAlpha: 1,
                y: 0,
                duration: 1,
                stagger: 0.12,
                ease: 'power3.out',
            },
        );
    }

    // Parallax is subtle on purpose: 40px at most, disabled on small screens.
    if (window.innerWidth >= 768) {
        document.querySelectorAll('[data-parallax]').forEach((element) => {
            gsap.to(element, {
                yPercent: -8,
                ease: 'none',
                scrollTrigger: {
                    trigger: element,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
        });
    }
}
