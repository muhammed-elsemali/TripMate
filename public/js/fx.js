/*
 * TripMate: small 3D effects for a computer with a mouse (Home, /places and the place page only).
 *
 *  1) Tilt:     a card leans a few degrees, the photo inside moves a little, a soft light follows the mouse.
 *  2) Hero:     the Home photo and the two number chips move at different depths.
 *  3) Magnetic: the main buttons move up to 6px toward the mouse.
 *
 * Only decoration. On phones, with "reduce motion", or without JavaScript nothing here happens.
 * Every moving value goes through ONE animation loop, so nothing jumps when the mouse comes back early.
 * Positions are measured when the mouse enters (in page coordinates, so scrolling does not break them),
 * never while it moves. Only transform, translate and opacity change.
 *
 * Loaded by resources/views/partials/fx.blade.php. Never on the driver card, admin, forms or the chat.
 */
(function () {
    'use strict';

    const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const allowed = () => mouse.matches && !calm.matches;
    const root = document.documentElement;

    const CARD_DEGREES = 6.5;     // place cards and "Start here" cards
    const ROW_DEGREES = 3.5;      // the "What can TripMate do?" rows are very wide, so a smaller angle looks the same
    const CARD_LIFT = 4;          // px, the same as the normal hover in app.css
    const PHOTO_ZOOM = 0.06;      // photo inside a card
    const PHOTO_SHIFT = 6;        // px
    const HERO_ZOOM = 0.08;       // hides the edges of the hero photo while it moves
    const HERO_SHIFT = 14;        // px
    const CHIP_SHIFT = [10, 6];   // px, one depth for each number chip
    const MAGNET_REACH = 60;      // px around the button
    const MAGNET_PULL = 6;        // px

    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const isMouse = (event) => event.pointerType === 'mouse' || event.pointerType === 'pen';

    // ---------- One loop for everything ----------
    let strength = 1;             // becomes 0.5 on a slow computer
    let last = 0;
    let running = false;
    const moving = new Set();     // objects with step(dt): returns true while there is still something to move

    const loop = (now) => {
        const frame = now - last;
        last = now;
        measureSpeed(frame);
        const dt = Math.min(frame, 50);
        moving.forEach((item) => { if (!item.step(dt)) moving.delete(item); });
        running = moving.size > 0;
        if (running) requestAnimationFrame(loop);
    };
    const wake = (item) => {
        moving.add(item);
        if (running) return;
        running = true;
        requestAnimationFrame((now) => { last = now; requestAnimationFrame(loop); });
    };

    // Slow computer? After 45 slow frames (on average under about 38 a second) use half the movement
    // and switch off the light and the floating chips.
    let frames = 0;
    let total = 0;
    const measureSpeed = (frame) => {
        if (strength < 1 || frame <= 0 || frame > 250) return;     // above 250 ms: the tab was in the background
        frames += 1;
        total += frame;
        if (frames < 45) return;
        if (total / frames > 26) {
            strength = 0.5;
            root.classList.add('fx-lite');
        }
        frames = 0;
        total = 0;
    };

    // A number that glides to its target (the same speed on a 60 Hz and a 120 Hz screen).
    const glide = (value, tau) => ({
        value, target: value,
        step(dt) {
            this.value += (this.target - this.value) * (1 - Math.exp(-dt / tau));
            if (Math.abs(this.target - this.value) < 0.002) this.value = this.target;
            return this.value !== this.target;
        },
    });
    const stepAll = (values, dt) => values.reduce((busy, value) => value.step(dt) || busy, false);

    const pageBox = (element) => {
        const box = element.getBoundingClientRect();
        return { left: box.left + window.scrollX, top: box.top + window.scrollY, width: box.width, height: box.height };
    };

    // ---------- 1) Tilt ----------
    const makeTilt = (card) => {
        const photo = card.querySelector('.place-card-media .place-visual');
        const degrees = card.classList.contains('feature-row') ? ROW_DEGREES : CARD_DEGREES;

        // x and y: where the mouse is on the card, from -1 to 1. on: 0 = resting, 1 = fully lifted.
        const x = glide(0, 75);
        const y = glide(0, 75);
        const on = glide(0, 85);                                   // back to flat in about 300 ms
        const zoom = glide(0, 170);
        let box = null;
        let inside = false;

        const light = document.createElement('span');
        light.className = 'fx-light';
        light.setAttribute('aria-hidden', 'true');
        const spot = document.createElement('i');
        light.appendChild(spot);
        (photo ? photo.parentElement : card).appendChild(light);
        card.classList.add('fx-tilt');

        const item = {
            step(dt) {
                const busy = stepAll([x, y, on, zoom], dt);
                if (!busy && !inside) {                            // back at rest: leave nothing behind
                    x.value = x.target = y.value = y.target = 0;
                    card.classList.remove('is-tilting');
                    card.style.transform = '';
                    if (photo) photo.style.transform = '';
                    return false;
                }
                // The side under the mouse comes closer to the eye.
                const angle = degrees * strength * on.value;
                card.style.transform = 'perspective(900px) translateY(' + (-CARD_LIFT * on.value).toFixed(2) + 'px)'
                    + ' rotateX(' + (y.value * angle).toFixed(3) + 'deg) rotateY(' + (-x.value * angle).toFixed(3) + 'deg)';
                if (photo) {
                    // The shift grows together with the zoom, so the edge of the photo can never show.
                    const shift = -PHOTO_SHIFT * strength * zoom.value;
                    photo.style.transform = 'translate3d(' + (x.value * shift).toFixed(2) + 'px, ' + (y.value * shift).toFixed(2) + 'px, 0)'
                        + ' scale(' + (1 + PHOTO_ZOOM * zoom.value).toFixed(4) + ')';
                }
                if (box) {
                    spot.style.transform = 'translate3d(' + (x.value * box.width / 2).toFixed(1) + 'px, ' + (y.value * box.height / 2).toFixed(1) + 'px, 0)';
                }
                return busy;
            },
        };

        const aim = (event) => {
            // While the card is still appearing (scroll reveal) that movement goes first.
            if (!inside || !box || card.hasAttribute('data-reveal')) return;
            x.target = clamp((event.pageX - box.left) / box.width * 2 - 1, -1, 1);
            y.target = clamp((event.pageY - box.top) / box.height * 2 - 1, -1, 1);
            on.target = 1;
            zoom.target = 1;
            card.classList.add('is-tilting');
            wake(item);
        };
        const rest = () => {
            if (!inside) return;
            inside = false;
            on.target = zoom.target = 0;                           // the card lies down from the side it was leaning to
            wake(item);
        };

        card.addEventListener('pointerenter', (event) => {
            if (!allowed() || !isMouse(event)) return;
            inside = true;
            box = pageBox(card);
            aim(event);
        }, { passive: true });
        card.addEventListener('pointermove', aim, { passive: true });
        card.addEventListener('pointerleave', rest, { passive: true });
        card.addEventListener('pointercancel', rest, { passive: true });
        resets.push(rest);
    };

    // ---------- 2) Home hero ----------
    const makeHero = (hero) => {
        const media = hero.querySelector('.hero-media');
        const chips = Array.from(hero.querySelectorAll('.stat-chip'));
        const x = glide(0, 180);
        const y = glide(0, 180);
        const zoom = glide(0, 450);
        let box = null;

        const item = {
            step(dt) {
                const busy = stepAll([x, y, zoom], dt);
                if (media) {
                    const shift = -HERO_SHIFT * strength * zoom.value;
                    media.style.transform = 'translate3d(' + (x.value * shift).toFixed(2) + 'px, ' + (y.value * shift).toFixed(2) + 'px, 0)'
                        + ' scale(' + (1 + HERO_ZOOM * zoom.value).toFixed(4) + ')';
                }
                chips.forEach((chip, i) => {
                    const depth = (CHIP_SHIFT[i] || 6) * strength;
                    chip.style.transform = 'translate3d(' + (x.value * depth).toFixed(2) + 'px, ' + (y.value * depth).toFixed(2) + 'px, 0)';
                });
                return busy;
            },
        };
        const rest = () => {
            x.target = y.target = 0;
            if (!allowed()) zoom.target = 0;
            wake(item);
        };

        hero.addEventListener('pointerenter', () => { box = pageBox(hero); }, { passive: true });
        hero.addEventListener('pointermove', (event) => {
            if (!allowed() || !isMouse(event) || !box) return;
            x.target = clamp((event.pageX - box.left) / box.width * 2 - 1, -1, 1);
            y.target = clamp((event.pageY - box.top) / box.height * 2 - 1, -1, 1);
            zoom.target = 1;
            wake(item);
        }, { passive: true });
        hero.addEventListener('pointerleave', rest, { passive: true });
        resets.push(rest);

        // The chips float slowly, but only while the hero is on the screen.
        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => {
                hero.classList.toggle('fx-float', entries[entries.length - 1].isIntersecting);
            }).observe(hero);
        }
    };

    // ---------- 3) Magnetic buttons ----------
    // zone: the part of the page where the mouse is followed. Only the nearest button moves.
    const makeMagnet = (zone, buttons) => {
        if (!zone || !buttons.length) return;
        const items = buttons.map((button) => {
            const x = glide(0, 90);
            const y = glide(0, 90);
            return {
                button, x, y, box: null,
                step(dt) {
                    const busy = stepAll([x, y], dt);
                    // "translate" and not "transform": the press effect (transform: scale) keeps working.
                    const still = !busy && x.value === 0 && y.value === 0;
                    button.style.translate = still ? '' : x.value.toFixed(2) + 'px ' + y.value.toFixed(2) + 'px';
                    return busy;
                },
            };
        });
        const measure = () => items.forEach((item) => {
            item.box = pageBox(item.button);
            item.box.left -= item.x.value;
            item.box.top -= item.y.value;
        });
        const pullTo = (item, x, y) => {
            if (item.x.target === x && item.y.target === y) return;
            item.x.target = x;
            item.y.target = y;
            wake(item);
        };
        const rest = () => items.forEach((item) => pullTo(item, 0, 0));

        zone.addEventListener('pointerenter', measure, { passive: true });
        zone.addEventListener('animationend', measure, { passive: true });     // the hero text has finished rising
        window.addEventListener('resize', () => { items.forEach((item) => { item.box = null; }); }, { passive: true });

        zone.addEventListener('pointermove', (event) => {
            if (!allowed() || !isMouse(event)) return;
            let nearest = null;
            let distance = MAGNET_REACH;
            items.forEach((item) => {
                if (!item.box) return;
                const dx = Math.max(item.box.left - event.pageX, 0, event.pageX - item.box.left - item.box.width);
                const dy = Math.max(item.box.top - event.pageY, 0, event.pageY - item.box.top - item.box.height);
                const away = Math.hypot(dx, dy);
                if (away < distance) { nearest = item; distance = away; }
            });
            items.forEach((item) => {
                if (item !== nearest) { pullTo(item, 0, 0); return; }
                const nx = clamp((event.pageX - item.box.left) / item.box.width * 2 - 1, -1, 1);
                const ny = clamp((event.pageY - item.box.top) / item.box.height * 2 - 1, -1, 1);
                const pull = MAGNET_PULL * strength * (1 - distance / MAGNET_REACH) / Math.max(1, Math.hypot(nx, ny));
                pullTo(item, nx * pull, ny * pull);
            });
        }, { passive: true });
        zone.addEventListener('pointerleave', rest, { passive: true });
        resets.push(rest);
    };

    // ---------- Start ----------
    const resets = [];
    let started = false;
    const start = () => {
        root.classList.toggle('fx', allowed());
        if (!allowed()) { resets.forEach((rest) => rest()); return; }
        if (started) return;
        started = true;

        document.querySelectorAll('.place-card, .audience-card, .feature-row').forEach(makeTilt);
        const hero = document.querySelector('.hero');
        if (hero) {
            makeHero(hero);
            makeMagnet(hero, Array.from(hero.querySelectorAll('.hero-actions .btn')));
        }
        const actions = document.querySelector('.place-actions');
        if (actions) makeMagnet(actions.closest('section'), Array.from(actions.querySelectorAll('.btn-accent')));
    };
    start();
    // The user can plug in a mouse or switch "reduce motion" on while the page is open.
    [mouse, calm].forEach((query) => { if (query.addEventListener) query.addEventListener('change', start); });
})();
