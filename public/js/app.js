/*
 * TripMate — small vanilla JavaScript (no libraries, no build step).
 */

// 1) Service worker: makes TripMate installable and shows an offline page without internet.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.warn('Service worker registration failed:', error);
        });
    });
}

// 2) "Install the app" banner. Chrome/Edge/Android fire "beforeinstallprompt" when installing is possible.
//    (iPhone Safari has no such event: users install via Share → "Add to Home Screen".)
let installEvent = null;
const installBanner = document.getElementById('install-banner');

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installEvent = event;
    if (installBanner) installBanner.hidden = false;
});

document.getElementById('install-button')?.addEventListener('click', async () => {
    if (!installEvent) return;
    installEvent.prompt();
    await installEvent.userChoice;
    installEvent = null;
    if (installBanner) installBanner.hidden = true;
});

window.addEventListener('appinstalled', () => {
    if (installBanner) installBanner.hidden = true;
});

// 3) Show / hide password buttons.
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? button.dataset.labelHide : button.dataset.labelShow);
    });
});

// 4) Close open dropdown menus (<details class="menu">) when clicking elsewhere or pressing Escape.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details.menu[open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.removeAttribute('open');
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('details.menu[open]').forEach((menu) => menu.removeAttribute('open'));
    }
});

// 5) Success messages fade out after 4 seconds.
document.querySelectorAll('[data-flash]').forEach((flash) => {
    setTimeout(() => {
        flash.classList.add('is-hiding');
        setTimeout(() => flash.remove(), 300);
    }, 4000);
});

// 6) Disable submit buttons after the first click, so a form is not sent twice.
document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = true; });
    });
});

// 7) Calm loading state: when a form with data-loading is sent (or a data-loading-link is clicked),
//    show "Planning your day…" on the button and dim the page a little.
document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        if (button && button.dataset.loadingText) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('span') || button;
            label.textContent = button.dataset.loadingText;
            button.classList.add('is-loading');
        }
        document.body.classList.add('is-busy');
    });
});
document.querySelectorAll('[data-loading-link]').forEach((link) => {
    link.addEventListener('click', () => document.body.classList.add('is-busy'));
});
// Coming back with the browser "Back" button: remove the loading look.
window.addEventListener('pageshow', () => {
    document.body.classList.remove('is-busy');
    document.querySelectorAll('button.is-loading').forEach((b) => { b.disabled = false; b.classList.remove('is-loading'); });
});

// 8) "Copy link" buttons: copy the current page address (the plan is in the URL).
document.querySelectorAll('[data-copy-link]').forEach((button) => {
    button.addEventListener('click', async () => {
        const label = button.querySelector('span') || button;
        const original = label.textContent;
        try {
            await navigator.clipboard.writeText(window.location.href);
        } catch (error) {
            window.prompt('', window.location.href); // older browsers: let the user copy by hand
            return;
        }
        label.textContent = button.dataset.copiedText || original;
        setTimeout(() => { label.textContent = original; }, 2000);
    });
});

// 9) "Copy" buttons with a fixed text to copy (e.g. the public link of a shared trip).
document.querySelectorAll('[data-copy-text]').forEach((button) => {
    button.addEventListener('click', async () => {
        const label = button.querySelector('span') || button;
        const original = label.textContent;
        try {
            await navigator.clipboard.writeText(button.dataset.copyText);
        } catch (error) {
            window.prompt('', button.dataset.copyText);
            return;
        }
        label.textContent = button.dataset.copiedText || original;
        setTimeout(() => { label.textContent = original; }, 2000);
    });
});

// 10) Driver card: keep the screen on (Screen Wake Lock API), when the browser supports it.
if (document.body.hasAttribute('data-wake-lock') && 'wakeLock' in navigator) {
    let lock = null;
    const requestLock = async () => {
        try {
            lock = await navigator.wakeLock.request('screen');
        } catch (error) {
            lock = null; // not allowed (e.g. battery saver) — the page still works
        }
    };
    requestLock();
    // The lock is released when the tab is hidden; ask again when the user comes back.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && lock === null) requestLock();
    });
}

// 11) "Full screen" button: only shown when the browser supports it.
document.querySelectorAll('[data-fullscreen]').forEach((button) => {
    if (!document.fullscreenEnabled) return;
    button.hidden = false;
    const label = button.querySelector('span');
    const original = label ? label.textContent : '';
    button.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch (error) { /* ignore: some browsers refuse */ }
    });
    document.addEventListener('fullscreenchange', () => {
        if (label) label.textContent = document.fullscreenElement ? button.dataset.labelExit : original;
    });
});

// ===================== Travel phrases (/phrases) =====================

// Same rules as App\Support\SearchText (PHP): Turkish letters → plain, Arabic short vowels removed.
function normalizeSearch(text) {
    return String(text)
        .replace(/I/g, 'ı').replace(/İ/g, 'i').toLowerCase()
        .replace(/ç/g, 'c').replace(/ğ/g, 'g').replace(/ı/g, 'i').replace(/ö/g, 'o')
        .replace(/ş/g, 's').replace(/ü/g, 'u').replace(/â/g, 'a').replace(/î/g, 'i').replace(/û/g, 'u')
        .replace(/[ً-ْـ]/g, '')
        .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
        .replace(/[^\p{L}\p{N}]+/gu, ' ')
        .replace(/\s+/g, ' ').trim();
}

// 12) Listen / Slow: the browser's own speech (speechSynthesis), Turkish voice. No external service.
//     Works for buttons added later too (assistant answers): clicks are caught on the whole page,
//     and window.tmRefreshSpeech(root) shows the new buttons when a Turkish voice exists.
(function () {
    const synth = ('speechSynthesis' in window) ? window.speechSynthesis : null;
    let voice = null;
    let decided = false;

    const findTurkishVoice = () => {
        try {
            return synth.getVoices().find((v) => (v.lang || '').toLowerCase().replace('_', '-').startsWith('tr')) || null;
        } catch (error) {
            return null;
        }
    };
    const refresh = (root = document) => {
        root.querySelectorAll('[data-speak]').forEach((b) => { b.hidden = !voice; });
        const note = document.querySelector('[data-audio-note]');
        if (note && decided) note.hidden = !!voice;
    };
    const update = (final) => {
        voice = synth ? findTurkishVoice() : null;
        if (!voice && !final) return;               // voices may still be loading
        decided = true;
        refresh();
    };
    window.tmRefreshSpeech = refresh;

    if (!document.querySelector('[data-speak]') && !document.querySelector('[data-chat-log]')) return;
    if (!synth) { update(true); return; }
    update(false);
    try { synth.addEventListener('voiceschanged', () => update(false)); } catch (error) { /* old browsers */ }
    setTimeout(() => update(true), 1500);          // after 1.5 s, decide

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-speak]');
        if (!button) return;
        try {
            synth.cancel();                         // stop anything still speaking
            const utterance = new SpeechSynthesisUtterance(button.dataset.speak);
            utterance.lang = 'tr-TR';
            if (voice) utterance.voice = voice;
            utterance.rate = parseFloat(button.dataset.rate) || 1;
            synth.speak(utterance);
        } catch (error) {
            const note = document.querySelector('[data-audio-note]');
            if (note) note.hidden = false;
        }
    });
})();

// 13) Favorites (stored only in this browser) + 14) instant search.
(function () {
    const cards = Array.from(document.querySelectorAll('[data-phrase]'));
    if (!cards.length) return;

    const KEY = 'tripmate.favorites';
    const read = () => {
        try { return JSON.parse(window.localStorage.getItem(KEY) || '[]'); } catch (error) { return null; }
    };
    const write = (list) => {
        try { window.localStorage.setItem(KEY, JSON.stringify(list)); return true; } catch (error) { return false; }
    };

    let favorites = read();
    let favoritesOnly = false;
    let query = '';
    const favChip = document.querySelector('[data-filter-favorites]');
    const emptySearch = document.querySelector('[data-phrase-empty]');
    const emptyFavorites = document.querySelector('[data-favorites-empty]');

    const apply = () => {
        let visible = 0;
        cards.forEach((card) => {
            const matchesSearch = query === '' || card.dataset.search.includes(query);
            const matchesFav = !favoritesOnly || (favorites || []).includes(card.dataset.phrase);
            const show = matchesSearch && matchesFav;
            card.closest('li').hidden = !show;
            if (show) visible++;
        });
        document.querySelectorAll('[data-phrase-group]').forEach((group) => {
            group.hidden = !group.querySelector('li:not([hidden])');
        });
        if (emptySearch) emptySearch.hidden = !(visible === 0 && !favoritesOnly);
        if (emptyFavorites) emptyFavorites.hidden = !(visible === 0 && favoritesOnly);
    };

    // Favorites only when this browser lets us store them.
    if (favorites !== null && write(favorites)) {
        document.querySelectorAll('[data-fav]').forEach((star) => {
            const slug = star.dataset.fav;
            star.hidden = false;
            star.setAttribute('aria-pressed', String(favorites.includes(slug)));
            star.addEventListener('click', () => {
                favorites = favorites.includes(slug) ? favorites.filter((s) => s !== slug) : [...favorites, slug];
                write(favorites);
                star.setAttribute('aria-pressed', String(favorites.includes(slug)));
                if (favoritesOnly) apply();
            });
        });
        if (favChip) {
            favChip.hidden = false;
            favChip.addEventListener('click', () => {
                favoritesOnly = !favoritesOnly;
                favChip.setAttribute('aria-pressed', String(favoritesOnly));
                apply();
            });
        }
    }

    const input = document.querySelector('[data-phrase-search]');
    if (input) {
        input.addEventListener('input', () => {
            query = normalizeSearch(input.value);
            apply();
        });
    }
})();

// ===================== Assistant chat (/assistant) =====================
// Without JavaScript the forms post normally. With JavaScript we send them with fetch,
// show a calm "thinking" bubble, and add the answer without reloading the page.
(function () {
    const log = document.querySelector('[data-chat-log]');
    if (!log) return;
    const input = document.querySelector('[data-chat-input]');

    const scrollToEnd = () => {
        const last = log.lastElementChild;
        // No smooth scrolling for people who turned animations off in their phone settings.
        const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (last) last.scrollIntoView({ block: 'end', behavior: calm ? 'auto' : 'smooth' });
    };
    if (log.children.length > 1) scrollToEnd();

    const bubble = (className, text) => {
        const li = document.createElement('li');
        li.className = 'msg ' + className;
        const div = document.createElement('div');
        div.className = 'bubble';
        div.textContent = text;                     // textContent: user text can never become HTML
        li.appendChild(div);
        log.appendChild(li);
        return li;
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-assistant-form]');
        if (!form) return;
        event.preventDefault();

        const data = new FormData(form);
        const text = String(data.get('message') || '').trim();
        if (!text) return;

        log.querySelectorAll('[data-suggestions]').forEach((s) => s.remove()); // chips only under the newest answer
        bubble('msg-user', text);
        const thinking = bubble('msg-bot msg-thinking', log.dataset.thinking || '…');
        thinking.querySelector('.bubble').innerHTML = '<span class="dots" aria-hidden="true"><span></span><span></span><span></span></span>';
        thinking.setAttribute('aria-label', log.dataset.thinking || '');
        if (form.hasAttribute('data-chat-main') && input) input.value = '';
        scrollToEnd();

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const json = await response.json().catch(() => ({}));
            if (response.ok && json.html) {
                thinking.outerHTML = json.html;     // server-rendered, already escaped
                if (window.tmRefreshSpeech) window.tmRefreshSpeech(log);
            } else {
                const message = response.status === 429 ? log.dataset.tooMany
                    : (json.errors && json.errors.message ? json.errors.message[0] : log.dataset.error);
                thinking.className = 'msg msg-bot msg-error';
                thinking.querySelector('.bubble').textContent = message;
            }
        } catch (error) {
            thinking.className = 'msg msg-bot msg-error';
            thinking.querySelector('.bubble').textContent = navigator.onLine === false ? log.dataset.offline : log.dataset.error;
        }

        scrollToEnd();
        if (input) input.focus();
    });
})();

// ===================== Motion =====================
// Only decoration: without JavaScript, without IntersectionObserver, or with "reduce motion"
// switched on, everything is simply visible and the numbers show their final value.
(function () {
    if (!('IntersectionObserver' in window)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // 15) Scroll reveal: [data-reveal] fades in and rises 16px the first time it is seen.
    const items = document.querySelectorAll('[data-reveal]');
    if (items.length) {
        const observer = new IntersectionObserver((entries) => {
            // Items that appear together come one after another (at most 6 steps).
            entries.filter((entry) => entry.isIntersecting).forEach((entry, i) => {
                const item = entry.target;
                item.style.setProperty('--reveal-i', Math.min(i, 5));
                item.classList.add('is-visible');
                observer.unobserve(item);
                // Afterwards remove the helper, so hover effects keep their own quick timing.
                setTimeout(() => {
                    item.removeAttribute('data-reveal');
                    item.style.removeProperty('--reveal-i');
                }, 1100);
            });
        }, { rootMargin: '0px 0px -6% 0px' });

        // Already on the screen when the page opens? Then do not hide it first (no flicker).
        items.forEach((item) => {
            const box = item.getBoundingClientRect();
            if (box.top < window.innerHeight && box.bottom > 0) item.removeAttribute('data-reveal');
            else observer.observe(item);
        });
        document.documentElement.classList.add('has-reveal');
    }

    // 16) Numbers on Home count up once (about 0.9 s) and end exactly on the real number.
    const counters = document.querySelectorAll('[data-count-up]');
    if (counters.length) {
        const run = (element) => {
            const target = parseInt(element.dataset.countUp, 10);
            if (!Number.isFinite(target)) return;
            const start = performance.now();
            const step = (now) => {
                const progress = Math.min((now - start) / 900, 1);
                element.textContent = String(Math.round(target * (1 - Math.pow(1 - progress, 3))));
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
            // Safety: if the tab is in the background the animation may stop, the number must still be right.
            setTimeout(() => { element.textContent = String(target); }, 1200);
        };
        const observer = new IntersectionObserver((entries) => {
            entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
                observer.unobserve(entry.target);
                run(entry.target);
            });
        });
        counters.forEach((counter) => observer.observe(counter));
    }
})();
