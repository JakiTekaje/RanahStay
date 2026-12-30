const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealSelector = 'main > *, main section, main article, main header, main footer, [data-scroll-reveal]';

function setupScrollEffects() {
    const scrollButton = document.createElement('button');
    scrollButton.className = 'scroll-to-top';
    scrollButton.type = 'button';
    scrollButton.textContent = '↑';
    scrollButton.setAttribute('aria-label', 'Kembali ke atas');
    scrollButton.title = 'Kembali ke atas';
    scrollButton.hidden = true;
    document.body.append(scrollButton);

    const updateScrollButton = () => {
        scrollButton.hidden = window.scrollY < 360;
    };

    window.addEventListener('scroll', updateScrollButton, { passive: true });
    updateScrollButton();

    scrollButton.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: reducedMotion ? 'auto' : 'smooth',
        });
    });

    if (reducedMotion || !('IntersectionObserver' in window)) {
        return;
    }

    document.documentElement.classList.add('scroll-reveal-enabled');

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -24px 0px',
    });
    const observedElements = new WeakSet();

    const observeRevealElement = (element) => {
        if (observedElements.has(element)) {
            return;
        }

        observedElements.add(element);
        element.setAttribute('data-scroll-reveal', '');
        revealObserver.observe(element);
    };

    const observeRevealElements = (root) => {
        if (root instanceof Element && root.matches(revealSelector)) {
            observeRevealElement(root);
        }

        root.querySelectorAll?.(revealSelector).forEach((element) => {
            observeRevealElement(element);
        });
    };

    observeRevealElements(document);

    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    observeRevealElements(node);
                }
            });
        });
    }).observe(document.body, {
        childList: true,
        subtree: true,
    });
}

if (document.body) {
    setupScrollEffects();
} else {
    document.addEventListener('DOMContentLoaded', setupScrollEffects, { once: true });
}
