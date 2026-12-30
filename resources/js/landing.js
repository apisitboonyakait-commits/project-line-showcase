import { getCsrfToken } from './utils/format';

export function initScrollReveal() {
    initMobileZoomLock();
    initLineClickTracking();

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealItems = document.querySelectorAll('[data-reveal]');

    if (prefersReduced || !('IntersectionObserver' in window)) {
        revealItems.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    if (revealItems.length) {
        document.documentElement.classList.add('js-motion');

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            {
                threshold: 0.08,
                rootMargin: '0px 0px -30px 0px',
            }
        );

        revealItems.forEach((el) => observer.observe(el));
    }

    initScrollMotion();
}

/**
 * ป้องกันการ Pinch-Zoom และ Double-Tap Zoom บนมือถือในหน้า Landing Page (รองรับ iOS Safari / LINE In-App Browser)
 */
function initMobileZoomLock() {
    if (!document.body.classList.contains('landing-body') || window.__landingZoomLocked) {
        return;
    }
    window.__landingZoomLocked = true;

    const blockGesture = (event) => event.preventDefault();
    document.addEventListener('gesturestart', blockGesture, { passive: false });
    document.addEventListener('gesturechange', blockGesture, { passive: false });
    document.addEventListener('gestureend', blockGesture, { passive: false });

    document.addEventListener(
        'touchmove',
        (event) => {
            if (event.touches && event.touches.length > 1) {
                event.preventDefault();
            }
        },
        { passive: false }
    );

    let lastTouchEnd = 0;
    document.addEventListener(
        'touchend',
        (event) => {
            if (event.target.closest('a, button, input, select, textarea, label, [role="button"]')) {
                return;
            }
            const now = Date.now();
            if (now - lastTouchEnd <= 300 && event.cancelable) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        },
        { passive: false }
    );
}

function initLineClickTracking() {
    if (!document.body.classList.contains('landing-body') || window.__lineClickTrackingReady) {
        return;
    }
    window.__lineClickTrackingReady = true;

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href*="line.me"], a[data-track-line]');
        if (!anchor) {
            return;
        }

        const token = getCsrfToken();
        if (!token) {
            return;
        }

        fetch('/track/line-click', {
            method: 'POST',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ path: window.location.pathname || '/' }),
        }).catch(() => {});
    });
}

function initScrollMotion() {
    const progressEl = document.querySelector('[data-scroll-progress]');
    const parallaxEls = document.querySelectorAll('[data-parallax]');

    if (!progressEl && !parallaxEls.length) {
        return;
    }

    let ticking = false;

    const update = () => {
        ticking = false;
        const scrollY = window.scrollY || window.pageYOffset;

        if (progressEl) {
            const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = maxScroll > 0 ? Math.min(1, Math.max(0, scrollY / maxScroll)) : 0;
            progressEl.style.transform = `scaleX(${ratio})`;
        }

        if (parallaxEls.length) {
            const vh = window.innerHeight;
            parallaxEls.forEach((el) => {
                const speed = parseFloat(el.dataset.parallax || '0.18');
                const rect = el.getBoundingClientRect();
                if (rect.bottom < -120 || rect.top > vh + 120) {
                    return;
                }
                const centerOffset = rect.top + rect.height / 2 - vh / 2;
                const shift = Math.max(-48, Math.min(48, centerOffset * speed * -0.25));
                el.style.setProperty('--parallax-y', `${shift.toFixed(1)}px`);
            });
        }
    };

    const requestTick = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    };

    update();
    window.addEventListener('scroll', requestTick, { passive: true });
    window.addEventListener('resize', requestTick, { passive: true });
}

/**
 * Hero Auto-Loop Image Reel (เปลี่ยนภาพอัตโนมัติทุก 4.5 วินาที พร้อม crossfade 0.55s ไม่มีปุ่มเลื่อน/ควบคุม)
 */
export function heroReel(total = 6, durationMs = 4500) {
    return {
        total,
        durationMs,
        active: 0,
        timer: null,
        onVisibilityChange: null,
        init() {
            if (this.total <= 1) {
                return;
            }
            this.start();
            this.onVisibilityChange = () => {
                if (document.hidden) {
                    this.stopTimer();
                } else {
                    this.start();
                }
            };
            document.addEventListener('visibilitychange', this.onVisibilityChange);
        },
        destroy() {
            this.stopTimer();
            if (this.onVisibilityChange) {
                document.removeEventListener('visibilitychange', this.onVisibilityChange);
            }
        },
        start() {
            this.stopTimer();
            this.timer = window.setInterval(() => {
                this.active = (this.active + 1) % this.total;
            }, this.durationMs);
        },
        stopTimer() {
            if (this.timer) {
                window.clearInterval(this.timer);
                this.timer = null;
            }
        },
    };
}

/**
 * Mobile Room Carousel (scroll-snap + dots + prev/next buttons)
 */
export function roomCarousel(total = 3) {
    return {
        total,
        active: 0,
        go(index) {
            const track = this.$refs.track;
            if (!track) {
                return;
            }
            const next = Math.max(0, Math.min(this.total - 1, index));
            const slide = track.children[next];
            if (slide) {
                track.scrollTo({
                    left: slide.offsetLeft - track.offsetLeft,
                    behavior: 'smooth',
                });
                this.active = next;
            }
        },
        sync() {
            const track = this.$refs.track;
            if (!track || !track.children.length) {
                return;
            }
            let closest = 0;
            let minDist = Infinity;
            const currentLeft = track.scrollLeft + track.offsetLeft;
            Array.from(track.children).forEach((el, idx) => {
                const dist = Math.abs(el.offsetLeft - currentLeft);
                if (dist < minDist) {
                    minDist = dist;
                    closest = idx;
                }
            });
            this.active = closest;
        },
    };
}
