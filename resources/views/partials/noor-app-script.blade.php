<script>
    /**
     * The app may be served from a subdirectory (e.g. XAMPP's default
     * htdocs/<project>/public mapping rather than a vhost rooted at
     * /public), so absolute paths like '/api/v1/...' must be resolved
     * against this base instead of assumed to start at the domain root.
     */
    const NOOR_BASE = {!! Js::from(rtrim(url('/'), '/')) !!};

    function noorUrl(path) {
        return path.startsWith('/') ? NOOR_BASE + path : path;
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

    async function apiFetch(url, options = {}) {
        url = noorUrl(url);
        await ensureCsrfCookie();

        const headers = {
            Accept: 'application/json',
            'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.headers || {}),
        };

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });

        const data = await response.json().catch(() => null);

        if (!response.ok) {
            const error = new Error((data && data.message) || 'Request failed');
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    /** Noor Path 24x24 stroke icon set (2px, round caps), matching the design spec. */
    const NOOR_ICON_PATHS = {
        flame: 'M12 3c1 3 4 5 4 9a4 4 0 0 1-8 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 0-8z',
        gem: 'M6 3h12l4 6-10 12L2 9z M2 9h20 M12 21 8 9l4-6 4 6-4 12',
        heart: 'M12 21C12 21 4 15 4 9a4.5 4.5 0 018-3 4.5 4.5 0 018 3c0 6-8 12-8 12z',
        star: 'M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8L12 3z',
        lock: 'M6 11V8a6 6 0 1112 0v3M5 11h14v10H5V11z',
        check: 'M5 13l4 4L19 7',
        'check-circle': 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        play: 'M7 4l14 8-14 8V4z',
        award: 'M12 15a5 5 0 100-10 5 5 0 000 10zM8.5 14L7 22l5-3 5 3-1.5-8',
        'chevron-right': 'M9 5l7 7-7 7',
        'chevron-left': 'M15 19l-7-7 7-7',
        clock: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2',
        'like-outline': 'M12 21C12 21 4 15 4 9a4.5 4.5 0 018-3 4.5 4.5 0 018 3c0 6-8 12-8 12z',
        comment: 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8-1.06 0-2.07-.14-3-.4L3 21l1.5-4.5C3.55 15.28 3 13.7 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        share: 'M4 12v7a1 1 0 001 1h14a1 1 0 001-1v-7M16 6l-4-4-4 4M12 2v13',
        plus: 'M12 5v14M5 12h14',
        user: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        settings: 'M12 15a3 3 0 100-6 3 3 0 000 6z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 11-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06A1.65 1.65 0 004.6 15a1.65 1.65 0 00-1.51-1H3a2 2 0 110-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06A1.65 1.65 0 009 4.6a1.65 1.65 0 001-1.51V3a2 2 0 114 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 110 4h-.09a1.65 1.65 0 00-1.51 1z',
        bell: 'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0',
    };

    function noorIcon(key, cls = 'h-5 w-5', color = 'currentColor') {
        const d = NOOR_ICON_PATHS[key] || NOOR_ICON_PATHS.star;
        return `<svg xmlns="http://www.w3.org/2000/svg" class="${cls}" fill="none" viewBox="0 0 24 24" stroke="${color}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"></path></svg>`;
    }
</script>
