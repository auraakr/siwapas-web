import { useEffect } from 'react';

/**
 * Scroll animations for the landing page, driven by plain data attributes so the components stay
 * declarative:
 *  - data-reveal (optionally "left", "right" or "zoom") fades an element in once it scrolls into view;
 *    data-reveal-delay="1".."5" staggers siblings.
 *  - data-parallax="0.12" moves an element down slower than the page scrolls.
 *
 * Nothing is hidden until this hook has run in the browser, so server-rendered content stays
 * readable without JavaScript, and everything is skipped for visitors who prefer reduced motion.
 * Elements that are already on screen when the hook starts are shown at once, so nothing flashes.
 */
export function useScrollReveal(): void {
    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const root = document.documentElement;
        const targets = Array.from(
            document.querySelectorAll<HTMLElement>('[data-reveal]'),
        );

        const pending = targets.filter((element) => {
            if (
                element.getBoundingClientRect().top <
                window.innerHeight * 0.92
            ) {
                element.classList.add('is-visible');

                return false;
            }

            return true;
        });

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                }
            },
            { rootMargin: '0px 0px -12% 0px', threshold: 0.08 },
        );

        pending.forEach((element) => observer.observe(element));
        root.classList.add('reveal-ready');

        const layers = Array.from(
            document.querySelectorAll<HTMLElement>('[data-parallax]'),
        );
        let frame = 0;

        const move = () => {
            frame = 0;
            const offset = window.scrollY;

            for (const layer of layers) {
                const speed = Number(layer.dataset.parallax) || 0;

                layer.style.transform = `translate3d(0, ${(offset * speed).toFixed(1)}px, 0)`;
            }
        };

        const onScroll = () => {
            if (frame === 0) {
                frame = requestAnimationFrame(move);
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        move();

        return () => {
            observer.disconnect();
            window.removeEventListener('scroll', onScroll);
            cancelAnimationFrame(frame);
            root.classList.remove('reveal-ready');
            layers.forEach((layer) => {
                layer.style.transform = '';
            });
        };
    }, []);
}
