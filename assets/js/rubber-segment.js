/**
 * RubberSegment Engine (Vanilla JS)
 * Based on React Bits <RubberSegment />
 * Features:
 * - Rubber dilation (stretch) and squash physics
 * - Dual-layer text clip-path inversion
 * - Dragging with rubber-band edge resistance
 * - Velocity tracking and momentum flick snapping
 * - Reliable page navigation (never blocks link clicks)
 * - Keyboard navigation (Arrow keys, Home, End, Enter)
 * - Auto responsive resizing
 */

(function () {
    'use strict';

    const RUBBER = 0.55;
    const MAX_VELOCITY = 2000;
    const DEADZONE = 4;
    const SLOP = 10;
    const DILATE = 0.19;
    const HANDOFF = 0.15;
    const FLICK = 110;

    const clamp = (val, min, max) => Math.min(max, Math.max(min, val));
    const rubber = (over, dim) => (over * dim * RUBBER) / (dim + RUBBER * Math.abs(over));
    const project = (v, glide) => {
        const d = 1 - 0.1 * Math.pow(0.05, glide / 100);
        return ((v / 1000) * d) / (1 - d);
    };

    const velocityOf = (hist, now) => {
        const recent = hist.filter(([t]) => now - t <= 100);
        if (recent.length < 2) return 0;
        const [t0, x0] = recent[0];
        const [t1, x1] = recent[recent.length - 1];
        return t1 - t0 >= 8 ? ((x1 - x0) / (t1 - t0)) * 1000 : 0;
    };

    const nearestSlot = (slots, x) => {
        let best = 0;
        for (let i = 1; i < slots.length; i++) {
            const midI = (slots[i].l + slots[i].r) / 2;
            const midBest = (slots[best].l + slots[best].r) / 2;
            if (Math.abs(midI - x) < Math.abs(midBest - x)) best = i;
        }
        return best;
    };

    function easeOutCubic(t) {
        return 1 - Math.pow(1 - t, 3);
    }

    function initRubberSegment(track) {
        if (!track || track.__rs_init) return;
        track.__rs_init = true;

        const items = Array.from(track.querySelectorAll('.rubber-segment__item:not(.rubber-segment__copy)'));
        const thumb = track.querySelector('.rubber-segment__thumb');
        if (!items.length || !thumb) return;

        // Configuration props from data attributes or defaults
        const radius = parseFloat(getComputedStyle(track).getPropertyValue('--rs-radius')) || 12;
        const inset = parseFloat(getComputedStyle(track).getPropertyValue('--rs-inset')) || 3;
        const thumbRadius = Math.max(0, radius - inset);
        const stretch = track.dataset.stretch !== undefined ? parseFloat(track.dataset.stretch) : 100;
        const squash = track.dataset.squash !== undefined ? parseFloat(track.dataset.squash) : 3;
        const speed = track.dataset.speed !== undefined ? parseFloat(track.dataset.speed) : 1;
        const glide = track.dataset.glide !== undefined ? parseFloat(track.dataset.glide) : 75;
        const draggable = track.hasAttribute('data-draggable');

        let activeIndex = items.findIndex(el => el.getAttribute('aria-checked') === 'true' || el.classList.contains('active'));
        const hasActive = activeIndex !== -1;
        if (!hasActive) {
            activeIndex = 0; // fallback slot for sizing
        }

        let committed = hasActive ? activeIndex : -1;
        let edgeL = 0;
        let edgeR = 0;
        let innerW = 0;
        let slots = [];
        let box = null;
        let gen = 0;
        let handoffTimer = null;
        let drag = null;
        let activeAnim = null;

        function t(seconds) {
            return seconds / speed;
        }

        function updateClipPath() {
            const clipRight = Math.max(0, innerW - edgeR);
            const clipLeft = Math.max(0, edgeL);
            const path = `inset(0px ${clipRight.toFixed(2)}px 0px ${clipLeft.toFixed(2)}px round ${thumbRadius}px)`;
            thumb.style.clipPath = path;
            thumb.style.webkitClipPath = path;
        }

        function measure() {
            box = track.getBoundingClientRect();
            slots = items.map(el => {
                const r = el.getBoundingClientRect();
                return {
                    l: r.left - box.left - inset,
                    r: r.right - box.left - inset
                };
            });
            innerW = box.width - inset * 2;

            if (committed >= 0) {
                jumpTo(committed);
            } else {
                thumb.style.opacity = '0';
            }
        }

        function jumpTo(i) {
            if (i < 0 || !slots[i]) {
                thumb.style.opacity = '0';
                return;
            }
            const s = slots[i];
            if (activeAnim) cancelAnimationFrame(activeAnim);
            clearTimeout(handoffTimer);
            gen++;
            edgeL = s.l;
            edgeR = s.r;
            thumb.style.opacity = '1';
            updateClipPath();
            updateAria(i);
        }

        function updateAria(i) {
            items.forEach((el, idx) => {
                const isActive = idx === i;
                el.setAttribute('aria-checked', isActive ? 'true' : 'false');
                el.tabIndex = isActive ? 0 : -1;
            });
        }

        function animateProperty(fromL, toL, fromR, toR, durationMs, easingFn, onComplete) {
            if (activeAnim) cancelAnimationFrame(activeAnim);
            const startTime = performance.now();

            function frame(now) {
                const elapsed = now - startTime;
                const progress = Math.min(1, elapsed / durationMs);
                const eased = easingFn(progress);

                edgeL = fromL + (toL - fromL) * eased;
                edgeR = fromR + (toR - fromR) * eased;
                updateClipPath();

                if (progress < 1) {
                    activeAnim = requestAnimationFrame(frame);
                } else {
                    activeAnim = null;
                    if (onComplete) onComplete();
                }
            }

            activeAnim = requestAnimationFrame(frame);
        }

        function land(to, initialVelocity, flick, withSquash) {
            const b = slots[to];
            if (!b) return;
            const currentGen = ++gen;
            const dir = Math.sign((b.l + b.r) / 2 - (edgeL + edgeR) / 2) || 1;
            const durationMs = t(flick ? 0.38 : 0.28) * 1000;

            const fromL = edgeL;
            const fromR = edgeR;
            const targetL = withSquash && squash > 0 && dir < 0 ? b.l + dir * squash : b.l;
            const targetR = withSquash && squash > 0 && dir > 0 ? b.r + dir * squash : b.r;

            thumb.style.opacity = '1';
            animateProperty(fromL, targetL, fromR, targetR, durationMs, easeOutCubic, function () {
                if (withSquash && squash > 0 && currentGen === gen) {
                    animateProperty(edgeL, b.l, edgeR, b.r, t(0.16) * 1000, easeOutCubic);
                }
            });
        }

        function travel(from, to) {
            const a = slots[from] || slots[0];
            const b = slots[to];
            if (!b) return;

            clearTimeout(handoffTimer);
            gen++;

            thumb.style.opacity = '1';
            const u = stretch / 100;
            const targetL = b.l + (Math.min(a.l, b.l) - b.l) * u;
            const targetR = b.r + (Math.max(a.r, b.r) - b.r) * u;
            const durationMs = t(DILATE) * 1000;

            animateProperty(edgeL, targetL, edgeR, targetR, durationMs, easeOutCubic);

            handoffTimer = setTimeout(function () {
                land(to, null, false, true);
            }, t(HANDOFF) * 1000);
        }

        function commit(i) {
            committed = i;
            updateAria(i);
        }

        function localX(e) {
            const b = box || track.getBoundingClientRect();
            return e.clientX - b.left - inset;
        }

        items.forEach((itemEl, idx) => {
            // Pointerdown: do NOT call setPointerCapture here so normal clicks are not canceled
            itemEl.addEventListener('pointerdown', function (e) {
                if (e.button !== 0) return;
                box = track.getBoundingClientRect();

                const x = localX(e);
                const onThumb = draggable && x >= edgeL && x <= edgeR && thumb.style.opacity !== '0';
                drag = {
                    id: e.pointerId,
                    x0: x,
                    slot: idx,
                    onThumb: onThumb,
                    live: false,
                    offset: 0,
                    w: 0,
                    hist: [[e.timeStamp, x]]
                };

                if (onThumb) {
                    clearTimeout(handoffTimer);
                    if (activeAnim) cancelAnimationFrame(activeAnim);
                    gen++;
                } else {
                    itemEl.dataset.pressed = '';
                }
            });

            // Click navigation: Smooth rubber feedback then navigate
            itemEl.addEventListener('click', function (e) {
                // Allow new tab open with Ctrl/Meta/Shift
                if (e.ctrlKey || e.metaKey || e.shiftKey) return;

                const href = itemEl.getAttribute('href');
                if (!href || href === '#' || href.startsWith('javascript:')) return;

                const targetIdx = idx;
                const from = committed >= 0 ? committed : targetIdx;

                commit(targetIdx);
                if (from !== targetIdx) {
                    travel(from, targetIdx);
                } else {
                    jumpTo(targetIdx);
                }

                // Smooth brief delay for rubber animation, then navigate
                e.preventDefault();
                setTimeout(function () {
                    window.location.href = href;
                }, 90);
            });
        });

        track.addEventListener('pointermove', function (e) {
            if (!drag || e.pointerId !== drag.id || !drag.onThumb) return;
            const x = localX(e);
            drag.hist.push([e.timeStamp, x]);
            if (drag.hist.length > 8) drag.hist.shift();

            if (!drag.live) {
                if (Math.abs(x - drag.x0) < DEADZONE) return;
                drag.live = true;
                drag.offset = x - edgeL;
                drag.w = edgeR - edgeL;
                track.dataset.held = '';
                try {
                    track.setPointerCapture(e.pointerId);
                } catch (err) {}
            }

            const l = x - drag.offset;
            const maxL = innerW - drag.w;

            if (l < 0) {
                edgeL = 0;
                edgeR = drag.w - rubber(-l, drag.w);
            } else if (l > maxL) {
                edgeR = innerW;
                edgeL = maxL + rubber(l - maxL, drag.w);
            } else {
                edgeL = l;
                edgeR = l + drag.w;
            }

            updateClipPath();
        });

        function endDrag(e) {
            if (!drag || e.pointerId !== drag.id) return;
            const d = drag;
            drag = null;
            delete track.dataset.held;
            items.forEach(el => delete el.dataset.pressed);

            if (d.live) {
                try {
                    track.releasePointerCapture(e.pointerId);
                } catch (err) {}

                const v = velocityOf(d.hist, e.timeStamp);
                const flick = Math.abs(v) > FLICK;
                let to = nearestSlot(slots, (edgeL + edgeR) / 2 + project(v, glide));
                if (flick && to === committed) to = clamp(to + Math.sign(v), 0, slots.length - 1);

                commit(to);
                land(to, v, flick, flick);

                // If dragged to a slot, navigate to that item's href
                const targetLink = items[to];
                if (targetLink && targetLink.getAttribute('href')) {
                    const href = targetLink.getAttribute('href');
                    setTimeout(function () {
                        window.location.href = href;
                    }, 180);
                }
            }
        }

        track.addEventListener('pointerup', endDrag);
        track.addEventListener('pointercancel', endDrag);

        track.addEventListener('keydown', function (e) {
            const last = items.length - 1;
            let next = null;
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') next = Math.min(last, (committed >= 0 ? committed : 0) + 1);
            else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = Math.max(0, (committed >= 0 ? committed : 0) - 1);
            else if (e.key === 'Home') next = 0;
            else if (e.key === 'End') next = last;
            else if (e.key === 'Enter' || e.key === ' ') {
                const activeEl = document.activeElement;
                if (activeEl && activeEl.getAttribute('href')) {
                    window.location.href = activeEl.getAttribute('href');
                }
                return;
            }

            if (next === null || next === committed) return;
            e.preventDefault();

            const from = committed >= 0 ? committed : next;
            commit(next);
            travel(from, next);
            if (items[next]) {
                items[next].focus();
                const targetHref = items[next].getAttribute('href');
                if (targetHref) {
                    setTimeout(function () {
                        window.location.href = targetHref;
                    }, 180);
                }
            }
        });

        measure();

        if (window.ResizeObserver) {
            const observer = new ResizeObserver(measure);
            observer.observe(track);
        }

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(measure);
        }

        window.addEventListener('resize', measure);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const segments = document.querySelectorAll('.rubber-segment');
        segments.forEach(initRubberSegment);
    });
})();
