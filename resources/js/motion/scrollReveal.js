/**
 * Scroll-based reveal, documented counter utilities, initial hash alignment,
 * and responsive desktop parallax powered by IntersectionObserver + requestAnimationFrame.
 *
 * Progressive enhancement: elements are never hidden unless `html.js-motion` is set,
 * which only happens when IntersectionObserver is supported and reduced motion is off.
 */
export function initScrollMotion() {
    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const state = {
        prefersReduced: motionQuery.matches,
        revealObserver: null,
        counterObserver: null,
        mutationObserver: null,
        trackedReveals: new Set(),
        trackedCounters: new Set(),
        sweepRafId: null,
        cleanupParallax: null,
    };

    const showAllImmediately = () => {
        document.documentElement.classList.remove('js-motion');
        document.querySelectorAll('[data-reveal]').forEach((el) => {
            el.classList.add('is-visible');
            state.revealObserver?.unobserve(el);
        });
        state.trackedReveals.clear();

        document.querySelectorAll('[data-counter]').forEach((el) => {
            snapCounterToTarget(el);
            state.counterObserver?.unobserve(el);
        });
        state.trackedCounters.clear();

        state.cleanupParallax?.();
        state.cleanupParallax = null;
    };

    if (state.prefersReduced || !('IntersectionObserver' in window)) {
        showAllImmediately();
        return;
    }

    const sweepViewport = () => {
        state.sweepRafId = null;
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        const thresholdY = viewportHeight * 1.02;

        Array.from(state.trackedReveals).forEach((el) => {
            if (!el.isConnected) {
                state.trackedReveals.delete(el);
                return;
            }
            const rect = el.getBoundingClientRect();
            if (rect.top <= thresholdY) {
                el.classList.add('is-visible');
                state.revealObserver?.unobserve(el);
                state.trackedReveals.delete(el);
            }
        });

        Array.from(state.trackedCounters).forEach((el) => {
            if (!el.isConnected) {
                state.trackedCounters.delete(el);
                return;
            }
            const rect = el.getBoundingClientRect();
            if (rect.bottom <= 0) {
                // Scrolled past cleanly (e.g. End key or deep #anchor): resolve immediately offscreen
                snapCounterToTarget(el);
                state.counterObserver?.unobserve(el);
                state.trackedCounters.delete(el);
            } else if (rect.top <= thresholdY && rect.bottom > 0) {
                animateCounter(el);
                state.counterObserver?.unobserve(el);
                state.trackedCounters.delete(el);
            }
        });
    };

    const scheduleSweep = () => {
        if (state.sweepRafId !== null) {
            return;
        }
        state.sweepRafId = window.requestAnimationFrame(sweepViewport);
    };

    state.revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
                state.trackedReveals.delete(entry.target);
            });
        },
        {
            rootMargin: '80px 0px 80px 0px',
            threshold: 0.01,
        }
    );

    state.counterObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                animateCounter(entry.target);
                observer.unobserve(entry.target);
                state.trackedCounters.delete(entry.target);
            });
        },
        {
            rootMargin: '48px 0px 48px 0px',
            threshold: 0.05,
        }
    );

    const registerNodes = (root = document) => {
        if (!(root instanceof Element || root instanceof Document)) {
            return;
        }

        const revealCandidates = [];
        if (root instanceof Element && root.hasAttribute('data-reveal')) {
            revealCandidates.push(root);
        }
        revealCandidates.push(...root.querySelectorAll('[data-reveal]'));

        revealCandidates.forEach((el) => {
            if (el.classList.contains('is-visible') || state.trackedReveals.has(el)) {
                return;
            }
            const delay = el.dataset.revealDelay;
            if (delay) {
                el.style.setProperty('--reveal-delay', `${Number(delay)}ms`);
            }
            state.trackedReveals.add(el);
            state.revealObserver.observe(el);
        });

        const counterCandidates = [];
        if (root instanceof Element && root.hasAttribute('data-counter')) {
            counterCandidates.push(root);
        }
        counterCandidates.push(...root.querySelectorAll('[data-counter]'));

        counterCandidates.forEach((el) => {
            if (el.dataset.counterDone === '1' || state.trackedCounters.has(el)) {
                return;
            }
            state.trackedCounters.add(el);
            state.counterObserver.observe(el);
        });
    };

    registerNodes(document);
    scheduleSweep();

    window.addEventListener('scroll', scheduleSweep, { passive: true });
    window.addEventListener('resize', scheduleSweep, { passive: true });
    window.addEventListener('hashchange', scheduleSweep);
    window.addEventListener('pageshow', scheduleSweep);
    window.addEventListener('load', scheduleSweep, { once: true });

    state.mutationObserver = new MutationObserver((mutations) => {
        let added = false;
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    registerNodes(node);
                    added = true;
                }
            });
        });
        if (added) {
            scheduleSweep();
        }
    });

    if (document.body) {
        state.mutationObserver.observe(document.body, {
            childList: true,
            subtree: true,
        });
    }

    state.cleanupParallax = initParallaxFallback();
    alignInitialHashTarget(scheduleSweep);

    motionQuery.addEventListener('change', (event) => {
        state.prefersReduced = event.matches;
        if (event.matches) {
            state.mutationObserver?.disconnect();
            showAllImmediately();
        }
    });
}

/**
 * Ensures direct navigation to `#anchor` URLs lands cleanly below the sticky header
 * even after web fonts load or scroll-behavior transitions complete.
 */
function alignInitialHashTarget(afterAlign) {
    const rawHash = window.location.hash;
    if (!rawHash || rawHash.length < 2) {
        return;
    }

    const id = decodeURIComponent(rawHash.slice(1));
    const target = document.getElementById(id);
    if (!target) {
        return;
    }

    let userInteracted = false;
    const markUserScrolled = () => {
        userInteracted = true;
    };

    window.addEventListener('wheel', markUserScrolled, { passive: true, once: true });
    window.addEventListener('touchstart', markUserScrolled, { passive: true, once: true });
    window.addEventListener('keydown', (e) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(e.key)) {
            userInteracted = true;
        }
    }, { passive: true, once: true });

    const performAlign = () => {
        if (userInteracted) {
            return;
        }
        const header = document.querySelector('header');
        const headerOffset = (header ? header.getBoundingClientRect().height : 96) + 16;
        const rect = target.getBoundingClientRect();

        // Only adjust if Chrome landed off-target (covered by header or too far away from target)
        if (Math.abs(rect.top - headerOffset) > 48) {
            const targetY = Math.max(0, Math.round(window.scrollY + rect.top - headerOffset));
            window.scrollTo({ top: targetY, behavior: 'auto' });
            afterAlign?.();
        }
    };

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            window.requestAnimationFrame(performAlign);
        });
    }

    window.addEventListener('load', () => {
        window.setTimeout(performAlign, 60);
    }, { once: true });
}

function initParallaxFallback() {
    const desktopQuery = window.matchMedia('(min-width: 1024px)');
    const targets = Array.from(document.querySelectorAll('[data-parallax]'));
    if (targets.length === 0) {
        return null;
    }

    let observer = null;
    let scrollAttached = false;
    const active = new Set();
    let ticking = false;

    const updatePositions = () => {
        ticking = false;
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        active.forEach((el) => {
            const rect = el.getBoundingClientRect();
            const centerOffset = (rect.top + rect.height / 2 - viewportHeight / 2) / viewportHeight;
            const speed = Number(el.dataset.parallaxSpeed ?? 18);
            const offsetY = Math.max(-speed, Math.min(speed, centerOffset * speed));
            el.style.transform = `translate3d(0, ${offsetY.toFixed(1)}px, 0)`;
        });
    };

    const onScroll = () => {
        if (!ticking && active.size > 0) {
            ticking = true;
            window.requestAnimationFrame(updatePositions);
        }
    };

    const teardown = () => {
        observer?.disconnect();
        observer = null;
        if (scrollAttached) {
            window.removeEventListener('scroll', onScroll);
            scrollAttached = false;
        }
        active.clear();
        targets.forEach((el) => {
            el.style.transform = '';
        });
    };

    const setupIfNeeded = () => {
        if (!desktopQuery.matches || CSS.supports('(animation-timeline: view()) and (animation-range: entry)')) {
            teardown();
            return;
        }
        if (observer) {
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        active.add(entry.target);
                    } else {
                        active.delete(entry.target);
                    }
                });

                if (active.size > 0 && !scrollAttached) {
                    window.addEventListener('scroll', onScroll, { passive: true });
                    scrollAttached = true;
                    updatePositions();
                } else if (active.size === 0 && scrollAttached) {
                    window.removeEventListener('scroll', onScroll);
                    scrollAttached = false;
                }
            },
            { rootMargin: '120px 0px' }
        );

        targets.forEach((el) => observer.observe(el));
    };

    setupIfNeeded();
    desktopQuery.addEventListener('change', setupIfNeeded);

    return () => {
        desktopQuery.removeEventListener('change', setupIfNeeded);
        teardown();
    };
}

function snapCounterToTarget(el) {
    if (el.dataset.counterDone === '1') {
        return;
    }
    const target = Number(el.dataset.counter);
    if (!Number.isFinite(target) || target <= 0) {
        return;
    }
    const prefix = el.dataset.counterPrefix ?? '';
    const suffix = el.dataset.counterSuffix ?? '';
    el.textContent = `${prefix}${target}${suffix}`;
    el.dataset.counterDone = '1';
}

function animateCounter(el) {
    if (el.dataset.counterDone === '1') {
        return;
    }
    const target = Number(el.dataset.counter);
    if (!Number.isFinite(target) || target <= 0) {
        return;
    }

    el.dataset.counterDone = '1';
    const prefix = el.dataset.counterPrefix ?? '';
    const suffix = el.dataset.counterSuffix ?? '';
    const startValue = Number(el.dataset.counterStart ?? 0);
    const duration = Number(el.dataset.counterDuration ?? 900);
    const startTime = performance.now();

    const step = (now) => {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(startValue + (target - startValue) * eased);
        el.textContent = `${prefix}${current}${suffix}`;

        if (progress < 1) {
            window.requestAnimationFrame(step);
        } else {
            el.textContent = `${prefix}${target}${suffix}`;
        }
    };

    window.requestAnimationFrame(step);
}
