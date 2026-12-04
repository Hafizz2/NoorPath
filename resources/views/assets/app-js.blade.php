{{-- The app's shared JavaScript, served as /assets/app.js (cached; see App\Support\AppAssets).
     Values that differ per person or page are set inline by partials/noor-app-script. --}}
    /**
     * UI text for the current language (lang/{locale}.json), for strings
     * built in JavaScript. t('Log in') → "ግባ"; :name placeholders work
     * like Laravel's: t(':count steps', { count: 9 }).
     */

    function t(key, replace = {}) {
        let line = NOOR_LINES[key] ?? key;
        for (const [name, value] of Object.entries(replace)) {
            line = line.split(':' + name).join(value);
        }
        return line;
    }

    /**
     * Turns an app path into a full address. Pages live under the app
     * (NOOR_BASE, e.g. /app/lessons/5); the API, the cached app files and
     * uploads live at the site root (NOOR_ROOT, e.g. /api/v1/...). Both may
     * sit in a subdirectory (XAMPP's htdocs/<project>/public), so absolute
     * paths are never assumed to start at the domain root.
     */

    function noorUrl(path) {
        if (!path.startsWith('/')) return path;
        if (/^\/(api|sanctum|assets|storage|images|vendor|build)(\/|\?|$)/.test(path)) return NOOR_ROOT + path;
        return path === '/' ? NOOR_BASE : NOOR_BASE + path;
    }

    function getCookie(name) {
        const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    }

    async function ensureCsrfCookie() {
        if (!getCookie('XSRF-TOKEN')) {
            await fetch(noorUrl('/sanctum/csrf-cookie'), { credentials: 'same-origin' });
        }
    }

    /**
     * Light / dark / system theme. The choice lives on this device only
     * (partials/noor-head applies it before first paint).
     */
    const noorTheme = {
        get() {
            try { return localStorage.getItem('rihla-theme') || 'system'; } catch (e) { return 'system'; }
        },
        set(theme) {
            try {
                if (theme === 'system') localStorage.removeItem('rihla-theme');
                else localStorage.setItem('rihla-theme', theme);
            } catch (e) {}
            const root = document.documentElement;
            if (theme === 'system') root.removeAttribute('data-theme');
            else root.setAttribute('data-theme', theme);
            const dark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.querySelectorAll('meta[name="theme-color"]').forEach((m) => {
                m.setAttribute('content', dark ? '#0A110E' : '#F6F2EA');
                m.removeAttribute('media');
            });
        },
    };

    /** State for partials/noor-picker (bottom-sheet select). */
    function noorPicker({ options, value = '', submit = false }) {
        return {
            open: false,
            query: '',
            value: value == null ? '' : String(value),
            get items() {
                return ((typeof options === 'function' ? options() : options) || []).map(o => ({ value: String(o.value), label: o.label }));
            },
            get filtered() {
                const q = this.query.trim().toLowerCase();
                return q ? this.items.filter(o => o.label.toLowerCase().includes(q)) : this.items;
            },
            get selectedLabel() {
                const option = this.items.find(o => o.value === this.value);
                return option ? option.label : '';
            },
            show() {
                this.query = '';
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
            },
            close() {
                this.open = false;
                document.documentElement.style.overflow = '';
            },
            choose(option) {
                const changed = option.value !== this.value;
                this.value = option.value;
                this.close();
                if (submit && changed) {
                    this.$nextTick(() => this.$root.closest('form')?.requestSubmit());
                }
            },
        };
    }

    /** Thin progress bar at the top: runs while any apiFetch() or page load is in flight. */
    const noorLoading = (() => {
        let active = 0, timer = null, width = 0;
        const bar = document.createElement('div');
        bar.className = 'noor-topbar';
        bar.setAttribute('role', 'progressbar');
        bar.setAttribute('aria-hidden', 'true');
        document.addEventListener('DOMContentLoaded', () => document.body.appendChild(bar));
        const tick = () => { width = Math.min(90, width + (90 - width) * 0.12); bar.style.width = width + '%'; };
        return {
            start() {
                if (active++ === 0) {
                    width = 8; bar.style.width = width + '%'; bar.classList.add('active');
                    clearInterval(timer); timer = setInterval(tick, 250);
                }
            },
            reset() { active = 0; clearInterval(timer); bar.classList.remove('active'); bar.style.width = '0'; },
            done() {
                if (active === 0 || --active > 0) return;
                clearInterval(timer);
                bar.style.width = '100%';
                setTimeout(() => { if (active === 0) { bar.classList.remove('active'); bar.style.width = '0'; } }, 300);
            },
        };
    })();

    // Leaving the page (links, form posts): keep the bar moving until the next page paints.
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented || e.metaKey || e.ctrlKey || link.target === '_blank') return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('tel:') || href.startsWith('mailto:') || link.origin !== location.origin) return;
        // Most pages open instantly (prerendered or cached); only show the bar if one is slow.
        setTimeout(() => noorLoading.start(), 350);
    });
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        noorLoading.start();
        // Disable the submit button and show a spinner so it can't be sent twice.
        const button = e.submitter || e.target.querySelector('[type="submit"]');
        if (button && !button.hasAttribute('data-no-busy')) {
            setTimeout(() => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.insertAdjacentHTML('afterbegin', '<span class="noor-spinner" aria-hidden="true"></span>');
            }, 0);
        }
    });
    // Back/forward cache restores the old page: clear the bar.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        noorLoading.reset();
        document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.querySelector('.noor-spinner')?.remove();
        });
    });


    /** One request to the API. Throws a TypeError when the server can't be reached at all. */
    async function noorRequest(url, { offline, ...options } = {}) {
        try { await ensureCsrfCookie(); } catch (e) { /* offline: the cookie from last time is still there */ }

        const headers = {
            Accept: 'application/json',
            'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.headers || {}),
        };

        return fetch(noorUrl(url), {
            credentials: 'same-origin',
            // Sanctum decides whether to use the login session from the
            // Referer header, so keep it even if the host strips referrers.
            referrerPolicy: 'same-origin',
            ...options,
            headers,
        });
    }

    /**
     * Calls the API and returns its JSON. Reads work offline from the copy
     * the service worker kept. For writes, pass `offline: result` (or a
     * function returning it): if there's no connection the request is saved
     * in the outbox, sent later, and `result` is returned straight away.
     */
    async function apiFetch(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        let response;
        try {
            if (method !== 'GET' && options.offline !== undefined && !navigator.onLine) throw new TypeError('offline');
            response = await noorRequest(url, options);
        } catch (e) {
            if (method !== 'GET' && options.offline !== undefined) {
                noorOutbox.add(url, method, options.body);
                const result = typeof options.offline === 'function' ? options.offline() : options.offline;
                return { ...result, queued: true };
            }
            const error = new Error(navigator.onLine ? 'Request failed' : t('You are offline. Connect to the internet and try again.'));
            error.offline = !navigator.onLine;
            throw error;
        }

        const data = await response.json().catch(() => null);

        if (!response.ok) {
            const error = new Error((data && data.message) || 'Request failed');
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    /**
     * Writes made offline (ticks, finished lessons, quiz results), kept on
     * this phone per user and sent in order once the connection is back.
     */
    const noorOutbox = (() => {
        const KEY = 'rihla-outbox-v1';
        const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
        const write = (items) => { try { localStorage.setItem(KEY, JSON.stringify(items)); } catch (e) {} };
        let flushing = false;

        return {
            add(url, method, body) {
                write([...read(), { id: Date.now() + '-' + Math.random().toString(36).slice(2, 7), user: NOOR_USER_ID, url, method, body: body || null }]);
                document.dispatchEvent(new CustomEvent('rihla:outbox'));
            },
            pending() { return read().filter(i => i.user === NOOR_USER_ID); },
            /** Lesson ids finished offline that the server hasn't heard about yet. */
            pendingLessons() {
                const ids = new Set();
                for (const item of this.pending()) {
                    const m = item.url.match(/\/lessons\/(\d+)\/(complete|quiz\/submit)$/);
                    if (!m) continue;
                    if (m[2] === 'complete') { ids.add(Number(m[1])); continue; }
                    try { if (JSON.parse(item.body).passed_offline) ids.add(Number(m[1])); } catch (e) {}
                }
                return ids;
            },
            async flush() {
                if (flushing || !navigator.onLine || !NOOR_USER_ID) return;
                flushing = true;
                let sent = 0;
                try {
                    for (const item of read()) {
                        if (item.user !== NOOR_USER_ID) continue;
                        let response;
                        try {
                            response = await noorRequest(item.url, { method: item.method, body: item.body });
                            if (response.status === 419) { // stale CSRF token: get a fresh one and retry once
                                document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
                                response = await noorRequest(item.url, { method: item.method, body: item.body });
                            }
                        } catch (e) { break; } // still offline
                        if (response.status === 401 || response.status === 419 || response.status === 429 || response.status >= 500) break;
                        // Sent (or refused for good, e.g. a day that can no longer be changed): drop it.
                        write(read().filter(i => i.id !== item.id));
                        sent++;
                    }
                } finally {
                    flushing = false;
                }
                if (sent) document.dispatchEvent(new CustomEvent('rihla:synced', { detail: { sent } }));
            },
        };
    })();

    // Keep the search index on the phone (~30 KB, cached by the service worker) so search works offline.
    window.addEventListener('load', () => {
        try { if (!navigator.onLine || sessionStorage.getItem('rihla-search-prefetched')) return; } catch (e) { return; }
        (window.requestIdleCallback || setTimeout)(() => noorRequest('/api/v1/search/index').then(() => {
            try { sessionStorage.setItem('rihla-search-prefetched', '1'); } catch (e) {}
        }).catch(() => {}));
    });

    window.addEventListener('online', () => noorOutbox.flush());
    document.addEventListener('DOMContentLoaded', () => noorOutbox.flush());

    /** Marks lessons finished offline as done in path data from the API (levels[].lessons[]). */
    function noorApplyPendingLessons(levels) {
        const done = noorOutbox.pendingLessons();
        if (!done.size) return;
        for (const level of levels || []) {
            for (const lesson of level.lessons || []) {
                if (done.has(lesson.id)) lesson.completed = true;
            }
        }
    }

    /**
     * "Download for offline": saves a journey's map, every lesson, its quiz
     * and their pictures on the phone, where the service worker finds them.
     * onProgress(done, total) is called as files are saved.
     */
    const noorDownloads = {
        KEY: 'rihla-downloads-v1',
        all() { try { return JSON.parse(localStorage.getItem(this.KEY)) || {}; } catch (e) { return {}; } },
        get(pathId) { return this.all()[NOOR_USER_ID + ':' + pathId] || null; },
        async path(pathId, onProgress = () => {}) {
            const pathData = (await apiFetch('/api/v1/paths/' + pathId)).data;
            const lessonIds = (pathData.levels || []).flatMap(level => (level.lessons || []).map(l => l.id));
            const pages = await caches.open('rihla-pages');
            const api = await caches.open('rihla-api');
            const media = await caches.open('rihla-media');

            const savePage = async (url) => {
                const response = await fetch(noorUrl(url), { credentials: 'same-origin' });
                if (response.ok && !response.redirected) await pages.put(noorUrl(url), response);
            };
            const saveApi = async (url) => {
                const response = await noorRequest(url);
                if (!response.ok) return null;
                await api.put(noorUrl(url), response.clone());
                return response.json();
            };

            const jobs = [() => savePage('/paths/' + pathId), () => saveApi('/api/v1/paths/' + pathId)];
            const imageUrls = new Set();
            for (const id of lessonIds) {
                jobs.push(
                    () => savePage('/lessons/' + id),
                    () => savePage('/lessons/' + id + '/quiz'),
                    () => savePage('/lessons/' + id + '/complete'),
                    async () => {
                        // Collect every picture, recording and PDF the lesson uses (cover, content blocks, questions).
                        // Videos are left out: too big for a whole journey on mobile data.
                        const lesson = await saveApi('/api/v1/lessons/' + id);
                        JSON.stringify(lesson || {}, (key, value) => {
                            if (typeof value === 'string' && /\.(png|jpe?g|webp|gif|svg|mp3|m4a|aac|ogg|oga|wav|pdf)(\?|$)/i.test(value)) imageUrls.add(value);
                            return value;
                        });
                    },
                );
            }

            let done = 0;
            const total = () => jobs.length + imageUrls.size;
            const run = async (job) => { try { await job(); } catch (e) { /* skip one failed file, keep going */ } onProgress(++done, total()); };
            // A few at a time: quick on Wi-Fi, gentle on slow mobile data.
            const queue = [...jobs];
            await Promise.all(Array.from({ length: 4 }, async () => { while (queue.length) await run(queue.shift()); }));
            await Promise.all([...imageUrls].map(url => run(async () => {
                if (!(await media.match(url))) await media.add(new Request(url, { mode: url.startsWith(location.origin) ? 'same-origin' : 'no-cors' }));
            })));

            const all = this.all();
            all[NOOR_USER_ID + ':' + pathId] = { at: Date.now(), lessons: lessonIds.length };
            try { localStorage.setItem(this.KEY, JSON.stringify(all)); } catch (e) {}
            return all[NOOR_USER_ID + ':' + pathId];
        },
    };

    /**
     * Service worker: keeps the app shell, pages and API answers on the phone
     * so Rihla opens and works without a connection (resources/js/app-sw.js, served as /app/sw.js).
     */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(noorUrl('/sw.js'), { scope: NOOR_BASE }).catch(() => {});
        });
    }

    /**
     * Phone notifications (daily reminders, gifts). Android and computers can
     * turn them on straight away; iPhones only once Rihla is added to the Home
     * Screen (iOS 16.4+). The server keeps one subscription per phone.
     */
    const noorPush = {
        supported() {
            return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        },
        needsInstall() {
            const iOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
            return iOS && !(window.matchMedia('(display-mode: standalone)').matches || navigator.standalone);
        },
        async current() {
            if (!this.supported() || Notification.permission !== 'granted') return null;
            const registration = await navigator.serviceWorker.ready;
            return registration.pushManager.getSubscription();
        },
        /** Asks the phone for permission (must follow a tap) and registers it. True when on. */
        async enable() {
            if (!this.supported()) return false;
            const settings = await apiFetch('/api/v1/me/reminders');
            if (!settings.public_key) return false;
            if (await Notification.requestPermission() !== 'granted') return false;

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription()
                || await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: noorBase64UrlBytes(settings.public_key) });
            const json = subscription.toJSON();
            const encodings = PushManager.supportedContentEncodings || ['aes128gcm'];

            await apiFetch('/api/v1/push/subscribe', {
                method: 'POST',
                body: JSON.stringify({ endpoint: json.endpoint, keys: json.keys, content_encoding: encodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm' }),
            });
            return true;
        },
        /** Stops notifications on this phone: at once on the phone, and on the server when it can be reached. */
        async disable() {
            const subscription = await this.current();
            if (!subscription) return;
            await Promise.allSettled([
                apiFetch('/api/v1/push/unsubscribe', { method: 'POST', body: JSON.stringify({ endpoint: subscription.endpoint }) }),
                subscription.unsubscribe(),
            ]);
        },
    };

    function noorBase64UrlBytes(value) {
        const base64 = (value + '='.repeat((4 - value.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/');
        return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));
    }

    /**
     * Cached pages and API answers belong to whoever was logged in. Clear them
     * on logout, and if a different person logs in on this phone.
     */
    async function noorClearUserCaches() {
        if (!('caches' in window)) return;
        await Promise.all(['rihla-pages', 'rihla-api'].map(name => caches.delete(name)));
    }
    (() => {
        let last = null;
        try { last = localStorage.getItem('rihla-user'); } catch (e) {}
        const current = NOOR_USER_ID === null ? '' : String(NOOR_USER_ID);
        if (last !== null && last !== current && current !== '') noorClearUserCaches();
        try { if (current !== '') localStorage.setItem('rihla-user', current); } catch (e) {}
    })();
    /*
     * Signing out (log out, or deleting the account): forget this person's
     * saved pages and stop their reminders on this phone, so whoever uses
     * it next doesn't get them. Never waits more than 3 seconds.
     */
    document.addEventListener('submit', (e) => {
        if (!e.target.matches('form[action$="/logout"], form[data-signs-out]')) return;
        e.preventDefault();
        try { localStorage.removeItem('rihla-user'); } catch (err) {}
        const cleanUp = Promise.allSettled([noorClearUserCaches(), noorPush.disable()]);
        Promise.race([cleanUp, new Promise((resolve) => setTimeout(resolve, 3000))]).finally(() => e.target.submit());
    }, true);

    /** Small "you're offline" / "synced" notice at the top of the screen. */
    document.addEventListener('DOMContentLoaded', () => {
        const pill = document.createElement('div');
        pill.className = 'noor-status-pill';
        pill.setAttribute('role', 'status');
        document.body.appendChild(pill);
        let hideTimer = null;
        const show = (html, kind, sticky) => {
            pill.innerHTML = html;
            pill.dataset.kind = kind;
            pill.classList.add('visible');
            clearTimeout(hideTimer);
            if (!sticky) hideTimer = setTimeout(() => pill.classList.remove('visible'), 2600);
        };
        const update = () => {
            if (!navigator.onLine) show(noorIcon('wifi-off', 16) + '<span>' + t('Offline — your progress is saved on this phone') + '</span>', 'offline', true);
            else pill.classList.remove('visible');
        };
        window.addEventListener('offline', update);
        window.addEventListener('online', update);
        document.addEventListener('rihla:outbox', () => { if (navigator.onLine) return; show(noorIcon('check', 16) + '<span>' + t('Saved — it will sync when you are back online') + '</span>', 'offline', false); setTimeout(update, 2700); });
        // Any page can show a short notice: dispatch rihla:notice with { text, kind: 'ok' | 'offline', icon }.
        document.addEventListener('rihla:notice', (e) => show(noorIcon(e.detail.icon || 'check-circle', 16) + '<span>' + e.detail.text + '</span>', e.detail.kind || 'ok', false));
        document.addEventListener('rihla:synced', () => show(noorIcon('check-circle', 16) + '<span>' + t('Your offline progress is synced') + '</span>', 'ok', false));
        update();
    });

    /** Opened from a search result (…#b12): scroll that article block into view and flash it. */
    function noorRevealBlock(el, index) {
        if (location.hash !== '#b' + index) return;
        setTimeout(() => {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.classList.add('noor-reveal');
        }, 350);
    }

    /**
     * Full-screen photo viewer: noorZoom(url) or noorZoom([url, …], startIndex).
     * Swipe between photos (a gallery), pinch to zoom, tap outside or Esc to close.
     */
    function noorZoom(images, start = 0) {
        const list = (Array.isArray(images) ? images : [images]).filter(Boolean);
        if (!list.length) return;
        const box = document.createElement('div');
        box.className = 'noor-zoom';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.innerHTML = '<button type="button" class="noor-zoom-close" aria-label="' + t('Close') + '">' + noorIcon('x', 22) + '</button>'
            + '<div class="noor-zoom-track">' + list.map((src) => '<figure><img src="' + src.replace(/"/g, '&quot;') + '" alt=""></figure>').join('') + '</div>'
            + (list.length > 1 ? '<div class="noor-zoom-count"></div>' : '');
        const track = box.querySelector('.noor-zoom-track');
        const count = box.querySelector('.noor-zoom-count');
        const close = () => { box.remove(); document.removeEventListener('keydown', onKey); };
        const onKey = (e) => { if (e.key === 'Escape') close(); };
        const showCount = () => { if (count) count.textContent = (Math.round(track.scrollLeft / track.clientWidth) + 1) + ' / ' + list.length; };
        box.addEventListener('click', (e) => { if (e.target === box || e.target.tagName === 'FIGURE' || e.target.closest('.noor-zoom-close')) close(); });
        track.addEventListener('scroll', showCount, { passive: true });
        document.addEventListener('keydown', onKey);
        document.body.appendChild(box);
        track.scrollLeft = track.clientWidth * start;
        showCount();
        box.querySelector('.noor-zoom-close').focus();
    }

    /** Lesson text: escaped, with **bold** and line breaks (authors type them like in Telegram). */
    function noorRich(text) {
        const safe = String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        return safe.replace(/\*\*(.+?)\*\*/g, '<b style="color: var(--np-text);">$1</b>').replace(/\n/g, '<br>');
    }

    function noorIsArabic(text) {
        return /[؀-ۿ]/.test(text || '');
    }

    function noorFileSize(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    /** State for a lesson audio player (partials/noor-audio-element). Slower speeds help with memorising. */
    function noorAudio() {
        return {
            playing: false, current: 0, duration: 0, rate: 1, failed: false,
            toggle() {
                const audio = this.$refs.audio;
                if (audio.paused) {
                    this.failed = false;
                    audio.play().catch(() => { this.failed = true; });
                } else {
                    audio.pause();
                }
            },
            seek(event) {
                const audio = this.$refs.audio;
                const box = event.currentTarget.getBoundingClientRect();
                if (audio.duration) audio.currentTime = Math.min(Math.max((event.clientX - box.left) / box.width, 0), 1) * audio.duration;
            },
            cycleRate() {
                const rates = [0.75, 1, 1.25, 1.5];
                this.rate = rates[(rates.indexOf(this.rate) + 1) % rates.length];
                this.$refs.audio.playbackRate = this.rate;
            },
            time(seconds) {
                const s = Math.floor(isFinite(seconds) ? seconds : 0);
                return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
            },
        };
    }

    /** A short, friendly message for a failed apiFetch(). */
    function noorErrorMessage(error) {
        if (error && (error.status === 401 || error.status === 419)) {
            return t('Your session has expired. Please log in again.');
        }
        return (error && error.message && error.message !== 'Request failed') ? error.message : t('Something went wrong. Please try again.');
    }

    /** The app icon set (App\Support\Icons) for icons drawn from JavaScript: noorIcon("flame", 20). */
    const NOOR_ICONS = {!! Js::from(\App\Support\Icons::forJs()) !!};

    function noorIcon(name, size = 20, color = "currentColor") {
        const body = NOOR_ICONS.icons[name] || NOOR_ICONS.icons.star;
        const filled = NOOR_ICONS.filled.includes(name);
        const stroke = size <= 16 ? 2.2 : 1.9;
        return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="${filled ? "currentColor" : "none"}" stroke="${filled ? "none" : "currentColor"}" stroke-width="${stroke}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color: ${color}">${body}</svg>`;
    }

    /*
     * Typing on a phone: keep the field being typed in visible above the
     * keyboard (habits, sign-up, stories, chat). The page itself shrinks with
     * the keyboard (viewport interactive-widget=resizes-content); this scrolls
     * the focused field into the part still visible.
     */
    (function () {
        function reveal(field) {
            const vv = window.visualViewport;
            const rect = field.getBoundingClientRect();
            const bottom = vv ? vv.height + vv.offsetTop : window.innerHeight;
            if (rect.bottom > bottom - 16 || rect.top < 72) field.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
        document.addEventListener('focusin', function (e) {
            const field = e.target;
            if (!field || !field.matches || !field.matches('input:not([type=checkbox]):not([type=radio]):not([type=hidden]), textarea, [contenteditable="true"]')) return;
            // Once the keyboard has opened (and again if it takes longer).
            setTimeout(function () { reveal(field); }, 320);
            setTimeout(function () { if (document.activeElement === field) reveal(field); }, 700);
        });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', function () {
                const field = document.activeElement;
                if (field && field.matches && field.matches('input, textarea')) reveal(field);
            });
        }
    })();
