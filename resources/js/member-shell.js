/**
 * Member App Shell — Two-level Instant Navigation:
 * 1) Top-level Tabs (Ringkasan, Booking, Poin, Profil): static header/nav, 0 ms indicator,
 *    lazy JSON fragment fetch, tab-specific skeleton, LRU cache, AbortController, History API.
 * 2) In-page Sub-tabs (Booking: Aktif/Selesai/Batal + Search/Pagination;
 *    Poin: Semua/Masuk/Terpakai + Pagination): static header/cards/pills, 0 ms pill switch,
 *    list-only skeleton, dedicated LRU cache, AbortController, inline error retry.
 */

const MAX_CACHE_ENTRIES = 20;
const MAX_SUBTAB_CACHE_ENTRIES = 30;
const FETCH_TIMEOUT_MS = 15000;
const VISIBILITY_STALE_MS = 5 * 60 * 1000;

const TAB_TTL_MS = {
    summary: 30 * 1000,
    bookings: 30 * 1000,
    points: 5 * 60 * 1000,
    profile: 5 * 60 * 1000,
};

const BADGE_SR_LABELS = {
    bookings: '(Ada booking yang perlu diperhatikan)',
    profile: '(Profil belum lengkap)',
};

function normalizePath(pathname) {
    const trimmed = pathname.replace(/\/+$/, '');
    return trimmed === '' ? '/' : trimmed;
}

function buildUrlKey(url) {
    const u = new URL(url, window.location.origin);
    return normalizePath(u.pathname) + u.search;
}

function parseServerOffset(isoString) {
    if (!isoString) return null;
    const ms = Date.parse(isoString);
    return Number.isNaN(ms) ? null : ms - Date.now();
}

function isEditableFocused(container) {
    const active = document.activeElement;
    if (!active || !container.contains(active)) return false;
    const tag = active.tagName;
    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || active.isContentEditable;
}

function resolveSubtabKey(tabKey, url) {
    const u = new URL(url, window.location.origin);
    if (tabKey === 'bookings') {
        const val = u.searchParams.get('tab') || 'active';
        return ['active', 'completed', 'cancelled'].includes(val) ? val : 'active';
    }
    if (tabKey === 'points') {
        const val = u.searchParams.get('filter') || 'all';
        return ['all', 'in', 'out'].includes(val) ? val : 'all';
    }
    return null;
}

function createLruCache(maxEntries) {
    const map = new Map();

    return {
        get(key) {
            const entry = map.get(key);
            if (!entry) return null;
            map.delete(key);
            map.set(key, entry);
            return entry;
        },
        peek(key) {
            return map.get(key) || null;
        },
        set(key, entry) {
            if (map.has(key)) {
                map.delete(key);
            } else if (map.size >= maxEntries) {
                const oldestKey = map.keys().next().value;
                if (oldestKey !== undefined) {
                    map.delete(oldestKey);
                }
            }
            map.set(key, entry);
        },
        delete(key) {
            map.delete(key);
        },
        deleteByTab(tabKey) {
            for (const [key, entry] of map.entries()) {
                if (entry.tab === tabKey) {
                    map.delete(key);
                }
            }
        },
        clear() {
            map.clear();
        },
    };
}

export function initMemberShell({ initialHtml = null } = {}) {
    const shell = document.querySelector('[data-member-shell]');
    const panel = document.getElementById('member-tab-panel');
    if (!shell || !panel) return null;

    let tabUrls = {};
    try {
        tabUrls = JSON.parse(shell.dataset.tabUrls || '{}');
    } catch {
        return null;
    }

    const pathToTab = new Map();
    Object.entries(tabUrls).forEach(([tabKey, rawUrl]) => {
        try {
            const parsed = new URL(rawUrl, window.location.origin);
            pathToTab.set(normalizePath(parsed.pathname), tabKey);
        } catch {
            // Ignore malformed URL
        }
    });

    if (pathToTab.size === 0) return null;

    const initialTab = shell.dataset.initialTab || resolveTabFromUrl(window.location.href);
    const initialOffset = parseServerOffset(shell.dataset.serverTime);
    if (initialOffset !== null) {
        window.pksServerOffset = initialOffset;
    }

    const cache = createLruCache(MAX_CACHE_ENTRIES);
    const subtabCache = createLruCache(MAX_SUBTAB_CACHE_ENTRIES);

    let activeController = null;
    let bgController = null;
    let activeSubtabController = null;
    let bgSubtabController = null;
    let navSeq = 0;
    let subtabSeq = 0;
    let currentKey = buildUrlKey(window.location.href);
    let currentTab = initialTab;
    let hiddenSince = null;

    // Cross-tab invalidation channel (best-effort)
    let broadcastChannel = null;
    try {
        if (typeof BroadcastChannel === 'function') {
            broadcastChannel = new BroadcastChannel('pks-member-shell');
            broadcastChannel.addEventListener('message', (event) => {
                if (event.data && event.data.type === 'invalidate') {
                    invalidateCache(event.data.targets, { broadcast: false });
                }
            });
        }
    } catch {
        broadcastChannel = null;
    }

    function resolveTabFromUrl(url) {
        try {
            const u = new URL(url, window.location.origin);
            if (u.origin !== window.location.origin) return null;
            return pathToTab.get(normalizePath(u.pathname)) || null;
        } catch {
            return null;
        }
    }

    function readInitialBadges() {
        const badges = {};
        document.querySelectorAll('[data-member-badge]').forEach((el) => {
            const key = el.getAttribute('data-member-badge');
            if (key) {
                badges[key] = !el.hidden;
            }
        });
        return badges;
    }

    function readCurrentSubtabCounts(tabKey) {
        const counts = {};
        panel.querySelectorAll(`[data-subtab-link="${tabKey}"] [data-subtab-count]`).forEach((el) => {
            const key = el.getAttribute('data-subtab-count');
            if (key) {
                const num = parseInt(el.textContent || '0', 10);
                counts[key] = Number.isNaN(num) ? 0 : num;
            }
        });
        return counts;
    }

    function isStale(entry) {
        const ttl = TAB_TTL_MS[entry.tab] ?? 30 * 1000;
        return Date.now() - entry.ts > ttl;
    }

    function invalidateCache(targets = 'all', { broadcast = true } = {}) {
        if (!targets || targets === 'all') {
            cache.clear();
            subtabCache.clear();
        } else {
            const list = Array.isArray(targets) ? targets : [targets];
            for (const target of list) {
                if (!target) continue;
                if (target === 'all') {
                    cache.clear();
                    subtabCache.clear();
                    break;
                }
                if (target.startsWith('/')) {
                    cache.delete(target);
                    subtabCache.delete(target);
                } else {
                    cache.deleteByTab(target);
                    subtabCache.deleteByTab(target);
                }
            }
        }

        if (broadcast && broadcastChannel) {
            try {
                broadcastChannel.postMessage({ type: 'invalidate', targets });
            } catch {
                // Ignore closed/unsupported broadcast channel
            }
        }
    }

    function setActiveTabIndicator(tabKey) {
        currentTab = tabKey;
        document.querySelectorAll('[data-member-tab]').forEach((el) => {
            if (el.getAttribute('data-member-tab') === tabKey) {
                el.setAttribute('aria-current', 'page');
            } else {
                el.removeAttribute('aria-current');
            }
        });
    }

    function setActiveSubtabIndicator(tabKey, subtabKey) {
        if (!subtabKey) return;
        panel.querySelectorAll(`[data-subtab-link="${tabKey}"]`).forEach((el) => {
            const isSelected = el.getAttribute('data-subtab-key') === subtabKey;
            el.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        });
        const subPanel = panel.querySelector(`[data-subtab-panel="${tabKey}"]`);
        if (subPanel) {
            subPanel.dataset.currentSubtab = subtabKey;
        }
    }

    function applySubtabCounts(tabKey, counts) {
        if (!counts || typeof counts !== 'object') return;
        panel.querySelectorAll(`[data-subtab-link="${tabKey}"] [data-subtab-count]`).forEach((el) => {
            const key = el.getAttribute('data-subtab-count');
            if (key && Object.prototype.hasOwnProperty.call(counts, key)) {
                const num = Number(counts[key]) || 0;
                el.textContent = String(num);
                el.hidden = num <= 0;
            }
        });
    }

    function applyBadges(badges) {
        if (!badges || typeof badges !== 'object') return;
        document.querySelectorAll('[data-member-badge]').forEach((el) => {
            const key = el.getAttribute('data-member-badge');
            if (key && Object.prototype.hasOwnProperty.call(badges, key)) {
                const visible = Boolean(badges[key]);
                el.hidden = !visible;
                let sr = el.querySelector('.sr-only');
                if (visible && !sr && BADGE_SR_LABELS[key]) {
                    sr = document.createElement('span');
                    sr.className = 'sr-only';
                    sr.textContent = BADGE_SR_LABELS[key];
                    el.appendChild(sr);
                } else if (!visible && sr) {
                    sr.remove();
                }
            }
        });
    }

    function replaceElementHtml(container, html) {
        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        container.replaceChildren(tpl.content);
        container.setAttribute('aria-busy', 'false');
    }

    function seedSubtabFromHtml(tabKey, urlKey, rawFullHtml, badges) {
        const tpl = document.createElement('template');
        tpl.innerHTML = rawFullHtml;
        const subPanel = tpl.content.querySelector(`[data-subtab-panel="${tabKey}"]`);
        if (!subPanel) return;

        const counts = {};
        tpl.content.querySelectorAll(`[data-subtab-link="${tabKey}"] [data-subtab-count]`).forEach((el) => {
            const k = el.getAttribute('data-subtab-count');
            if (k) {
                const n = parseInt(el.textContent || '0', 10);
                counts[k] = Number.isNaN(n) ? 0 : n;
            }
        });

        subtabCache.set(urlKey, {
            tab: tabKey,
            subtab: subPanel.dataset.currentSubtab || resolveSubtabKey(tabKey, urlKey),
            html: subPanel.innerHTML,
            title: document.title,
            counts,
            badges: badges || null,
            ts: Date.now(),
        });
    }

    function showTopSkeleton(tabKey) {
        const tpl = shell.querySelector(`template[data-member-skeleton="${tabKey}"]`)
            || shell.querySelector('template[data-member-skeleton="summary"]');
        panel.setAttribute('aria-busy', 'true');
        if (tpl) {
            panel.replaceChildren(tpl.content.cloneNode(true));
        }
    }

    function showSubtabSkeleton(tabKey, subPanel) {
        const tpl = panel.querySelector(`template[data-subtab-skeleton="${tabKey}"]`);
        subPanel.setAttribute('aria-busy', 'true');
        if (tpl) {
            subPanel.replaceChildren(tpl.content.cloneNode(true));
        }
    }

    function renderErrorInto(container, url, message, onRetry) {
        const tpl = shell.querySelector('template[data-member-error]');
        container.setAttribute('aria-busy', 'false');
        if (!tpl) {
            window.location.assign(url);
            return;
        }

        const fragment = tpl.content.cloneNode(true);
        const msgEl = fragment.querySelector('[data-member-error-message]');
        if (msgEl && message) {
            msgEl.textContent = message;
        }

        const retryBtn = fragment.querySelector('[data-member-retry]');
        if (retryBtn) {
            retryBtn.addEventListener('click', onRetry);
        }

        const reloadLink = fragment.querySelector('[data-member-hard-reload]');
        if (reloadLink) {
            reloadLink.setAttribute('href', url);
            reloadLink.addEventListener('click', (e) => {
                e.preventDefault();
                window.location.assign(url);
            });
        }

        container.replaceChildren(fragment);
    }

    function saveCurrentScrollToHistory() {
        try {
            const prev = window.history.state && window.history.state.memberShell
                ? window.history.state
                : { memberShell: true, url: currentKey, tab: currentTab };
            window.history.replaceState(
                { ...prev, scrollY: window.scrollY },
                '',
                window.location.href
            );
        } catch {
            // Ignore restricted history API contexts
        }
    }

    function abortSubtabPending({ includeBackground = true } = {}) {
        if (activeSubtabController) {
            activeSubtabController.abort();
            activeSubtabController = null;
        }
        if (includeBackground && bgSubtabController) {
            bgSubtabController.abort();
            bgSubtabController = null;
        }
    }

    function abortAllPending({ includeBackground = true } = {}) {
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
        if (includeBackground && bgController) {
            bgController.abort();
            bgController = null;
        }
        abortSubtabPending({ includeBackground });
    }

    async function fetchJson(url, controller, { subtab = false } = {}) {
        const timeoutId = setTimeout(() => {
            controller.abort(new DOMException('Request timeout', 'TimeoutError'));
        }, FETCH_TIMEOUT_MS);

        const headers = {
            'X-Member-Fragment': '1',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        };
        if (subtab) {
            headers['X-Member-Subtab'] = '1';
        }

        try {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers,
                signal: controller.signal,
            });

            if (response.redirected || response.status === 401 || response.status === 403 || response.status === 419) {
                return { fullReload: true };
            }

            if (!response.ok) {
                const err = new Error('Server mengembalikan kesalahan saat memuat data.');
                err.status = response.status;
                throw err;
            }

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                return { fullReload: true };
            }

            const data = await response.json();
            if (!data || typeof data.html !== 'string') {
                return { fullReload: true };
            }

            return { data };
        } finally {
            clearTimeout(timeoutId);
        }
    }

    function applyServerTime(serverTime) {
        const offset = parseServerOffset(serverTime);
        if (offset !== null) {
            window.pksServerOffset = offset;
        }
    }

    function classifyFetchError(err, controller) {
        const isTimeout = err?.name === 'TimeoutError'
            || (controller.signal.aborted && controller.signal.reason?.name === 'TimeoutError');

        if (err?.name === 'AbortError' && !isTimeout) {
            return { abortedByUser: true, message: null };
        }

        let message = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.';
        if (!navigator.onLine) {
            message = 'Perangkat sedang offline. Sambungkan ke internet lalu ketuk Coba Lagi.';
        } else if (isTimeout) {
            message = 'Koneksi membutuhkan waktu terlalu lama. Silakan coba lagi.';
        } else if (err?.status >= 500) {
            message = 'Terjadi gangguan sementara pada server. Silakan coba lagi beberapa saat.';
        }

        return { abortedByUser: false, message };
    }

    function revalidateTopInBackground(url, key, previousHtml, expectedSeq) {
        if (bgController) {
            bgController.abort();
        }
        const controller = new AbortController();
        bgController = controller;

        fetchJson(url, controller, { subtab: false })
            .then((result) => {
                if (bgController === controller) {
                    bgController = null;
                }
                if (expectedSeq !== navSeq || currentKey !== key) return;
                if (result.fullReload) {
                    window.location.assign(url);
                    return;
                }

                const { data } = result;
                applyServerTime(data.server_time);
                const resolvedTab = data.tab || resolveTabFromUrl(url) || currentTab;
                const updatedEntry = {
                    tab: resolvedTab,
                    html: data.html,
                    title: data.title || document.title,
                    badges: data.badges || null,
                    ts: Date.now(),
                };
                cache.set(key, updatedEntry);
                seedSubtabFromHtml(resolvedTab, key, data.html, updatedEntry.badges);
                applyBadges(updatedEntry.badges);
                if (updatedEntry.title) {
                    document.title = updatedEntry.title;
                }

                if (updatedEntry.html !== previousHtml && !isEditableFocused(panel)) {
                    replaceElementHtml(panel, updatedEntry.html);
                }
            })
            .catch(() => {
                if (bgController === controller) {
                    bgController = null;
                }
            });
    }

    function revalidateSubtabInBackground(tabKey, url, key, previousHtml, expectedNavSeq, expectedSubSeq) {
        if (bgSubtabController) {
            bgSubtabController.abort();
        }
        const controller = new AbortController();
        bgSubtabController = controller;

        fetchJson(url, controller, { subtab: true })
            .then((result) => {
                if (bgSubtabController === controller) {
                    bgSubtabController = null;
                }
                if (expectedNavSeq !== navSeq || expectedSubSeq !== subtabSeq || currentKey !== key) return;
                if (result.fullReload) {
                    window.location.assign(url);
                    return;
                }

                const subPanel = panel.querySelector(`[data-subtab-panel="${tabKey}"]`);
                if (!subPanel) return;

                const { data } = result;
                applyServerTime(data.server_time);
                const updatedEntry = {
                    tab: tabKey,
                    subtab: data.subtab || resolveSubtabKey(tabKey, url),
                    html: data.html,
                    title: data.title || document.title,
                    counts: data.counts || null,
                    badges: data.badges || null,
                    ts: Date.now(),
                };
                subtabCache.set(key, updatedEntry);
                applySubtabCounts(tabKey, updatedEntry.counts);
                applyBadges(updatedEntry.badges);

                if (updatedEntry.html !== previousHtml && !isEditableFocused(subPanel)) {
                    replaceElementHtml(subPanel, updatedEntry.html);
                }
            })
            .catch(() => {
                if (bgSubtabController === controller) {
                    bgSubtabController = null;
                }
            });
    }

    /**
     * In-page sub-tab navigation (e.g. Booking Aktif/Selesai/Batal or Points Semua/Masuk/Terpakai).
     * Keeps header, balance card, and segmented pill bar completely static.
     */
    async function navigateSubtab(tabKey, rawUrl, {
        replace = false,
        fromPopstate = false,
        restoreScrollY = null,
        force = false,
        scrollToSubtab = false,
    } = {}) {
        const subPanel = panel.querySelector(`[data-subtab-panel="${tabKey}"]`);
        if (!subPanel) {
            return navigate(rawUrl, { replace, fromPopstate, restoreScrollY, force });
        }

        const parsed = new URL(rawUrl, window.location.origin);
        const targetUrl = parsed.pathname + parsed.search + parsed.hash;
        const targetKey = buildUrlKey(parsed.href);
        const subtabKey = resolveSubtabKey(tabKey, parsed.href);

        if (!fromPopstate) {
            saveCurrentScrollToHistory();
        }

        // Instant active pill switch (0 ms) — header & pills stay static!
        setActiveTabIndicator(tabKey);
        setActiveSubtabIndicator(tabKey, subtabKey);

        // Sync URL with History API
        if (!fromPopstate) {
            const state = { memberShell: true, url: targetKey, tab: tabKey, subtab: subtabKey, scrollY: window.scrollY };
            try {
                if (replace || targetKey === currentKey) {
                    window.history.replaceState(state, '', targetUrl);
                } else {
                    window.history.pushState(state, '', targetUrl);
                }
            } catch {
                // Ignore restricted history API contexts
            }
        }

        currentKey = targetKey;

        // Abort any pending sub-tab request and increment token
        abortSubtabPending({ includeBackground: true });
        const expectedNavSeq = navSeq;
        const seq = ++subtabSeq;

        // Cache hit -> 0 ms instant list swap (no skeleton!)
        const cached = !force ? subtabCache.get(targetKey) : null;
        if (cached) {
            applySubtabCounts(tabKey, cached.counts);
            applyBadges(cached.badges);
            replaceElementHtml(subPanel, cached.html);

            if (fromPopstate && typeof restoreScrollY === 'number') {
                window.scrollTo({ top: restoreScrollY, behavior: 'instant' });
            } else if (scrollToSubtab) {
                const rect = subPanel.getBoundingClientRect();
                if (rect.top < 120) {
                    window.scrollTo({ top: Math.max(0, window.scrollY + rect.top - 128), behavior: 'smooth' });
                }
            }

            if (isStale(cached)) {
                revalidateSubtabInBackground(tabKey, parsed.href, targetKey, cached.html, expectedNavSeq, seq);
            }
            return;
        }

        // Cache miss -> list-only skeleton inside [data-subtab-panel]
        showSubtabSkeleton(tabKey, subPanel);

        const controller = new AbortController();
        activeSubtabController = controller;

        try {
            const result = await fetchJson(parsed.href, controller, { subtab: true });
            if (expectedNavSeq !== navSeq || seq !== subtabSeq) return;
            if (activeSubtabController === controller) {
                activeSubtabController = null;
            }

            if (result.fullReload) {
                window.location.assign(parsed.href);
                return;
            }

            const { data } = result;
            applyServerTime(data.server_time);

            const entry = {
                tab: tabKey,
                subtab: data.subtab || subtabKey,
                html: data.html,
                title: data.title || document.title,
                counts: data.counts || null,
                badges: data.badges || null,
                ts: Date.now(),
            };
            subtabCache.set(targetKey, entry);

            setActiveSubtabIndicator(tabKey, entry.subtab);
            applySubtabCounts(tabKey, entry.counts);
            applyBadges(entry.badges);
            replaceElementHtml(subPanel, entry.html);

            if (fromPopstate && typeof restoreScrollY === 'number') {
                window.scrollTo({ top: restoreScrollY, behavior: 'instant' });
            } else if (scrollToSubtab) {
                const rect = subPanel.getBoundingClientRect();
                if (rect.top < 120) {
                    window.scrollTo({ top: Math.max(0, window.scrollY + rect.top - 128), behavior: 'smooth' });
                }
            }
        } catch (err) {
            if (expectedNavSeq !== navSeq || seq !== subtabSeq) return;
            if (activeSubtabController === controller) {
                activeSubtabController = null;
            }

            const { abortedByUser, message } = classifyFetchError(err, controller);
            if (abortedByUser) return;

            renderErrorInto(subPanel, parsed.href, message, () => {
                navigateSubtab(tabKey, parsed.href, { replace: true, force: true });
            });
        }
    }

    /**
     * Top-level member tab navigation (Ringkasan, Booking, Poin, Profil).
     */
    async function navigate(rawUrl, {
        replace = false,
        fromPopstate = false,
        restoreScrollY = null,
        force = false,
        focusPanel = false,
    } = {}) {
        const tabKey = resolveTabFromUrl(rawUrl);
        if (!tabKey) {
            window.location.assign(rawUrl);
            return;
        }

        // If already on this top-level tab and a sub-tab panel is mounted, swap ONLY the sub-tab panel!
        if (!force && tabKey === currentTab && panel.querySelector(`[data-subtab-panel="${tabKey}"]`)) {
            return navigateSubtab(tabKey, rawUrl, {
                replace,
                fromPopstate,
                restoreScrollY,
                force,
            });
        }

        const parsed = new URL(rawUrl, window.location.origin);
        const targetUrl = parsed.pathname + parsed.search + parsed.hash;
        const targetKey = buildUrlKey(parsed.href);

        if (!fromPopstate) {
            saveCurrentScrollToHistory();
        }

        // Instant active tab indicator (0 ms)
        setActiveTabIndicator(tabKey);

        // Sync History API
        if (!fromPopstate) {
            const state = {
                memberShell: true,
                url: targetKey,
                tab: tabKey,
                subtab: resolveSubtabKey(tabKey, parsed.href),
                scrollY: 0,
            };
            try {
                if (replace || targetKey === currentKey) {
                    window.history.replaceState(state, '', targetUrl);
                } else {
                    window.history.pushState(state, '', targetUrl);
                }
            } catch {
                // Ignore restricted history API contexts
            }
        }

        currentKey = targetKey;

        abortAllPending({ includeBackground: true });
        const seq = ++navSeq;
        subtabSeq++;

        const cached = !force ? cache.get(targetKey) : null;
        if (cached) {
            if (cached.title) {
                document.title = cached.title;
            }
            applyBadges(cached.badges);
            replaceElementHtml(panel, cached.html);

            if (fromPopstate && typeof restoreScrollY === 'number') {
                window.scrollTo({ top: restoreScrollY, behavior: 'instant' });
            } else if (!fromPopstate) {
                window.scrollTo({ top: 0, behavior: 'instant' });
            }

            if (focusPanel) {
                panel.focus({ preventScroll: true });
            }

            if (isStale(cached)) {
                revalidateTopInBackground(parsed.href, targetKey, cached.html, seq);
            }
            return;
        }

        showTopSkeleton(tabKey);
        if (!fromPopstate) {
            window.scrollTo({ top: 0, behavior: 'instant' });
        }

        const controller = new AbortController();
        activeController = controller;

        try {
            const result = await fetchJson(parsed.href, controller, { subtab: false });
            if (seq !== navSeq) return;
            if (activeController === controller) {
                activeController = null;
            }

            if (result.fullReload) {
                window.location.assign(parsed.href);
                return;
            }

            const { data } = result;
            applyServerTime(data.server_time);

            const resolvedTab = data.tab || tabKey;
            const entry = {
                tab: resolvedTab,
                html: data.html,
                title: data.title || document.title,
                badges: data.badges || null,
                ts: Date.now(),
            };
            cache.set(targetKey, entry);
            seedSubtabFromHtml(resolvedTab, targetKey, data.html, entry.badges);

            if (entry.title) {
                document.title = entry.title;
            }
            applyBadges(entry.badges);
            replaceElementHtml(panel, entry.html);

            if (fromPopstate && typeof restoreScrollY === 'number') {
                window.scrollTo({ top: restoreScrollY, behavior: 'instant' });
            }
            if (focusPanel) {
                panel.focus({ preventScroll: true });
            }
        } catch (err) {
            if (seq !== navSeq) return;
            if (activeController === controller) {
                activeController = null;
            }

            const { abortedByUser, message } = classifyFetchError(err, controller);
            if (abortedByUser) return;

            renderErrorInto(panel, parsed.href, message, () => {
                navigate(parsed.href, { replace: true, force: true });
            });
        }
    }

    // Seed initial SSR page & sub-tab (if any) into cache using clean pre-Alpine HTML
    if (initialTab) {
        const cleanInitialHtml = initialHtml !== null ? initialHtml : panel.innerHTML;
        const initialBadges = readInitialBadges();

        cache.set(currentKey, {
            tab: initialTab,
            html: cleanInitialHtml,
            title: document.title,
            badges: initialBadges,
            ts: Date.now(),
        });
        seedSubtabFromHtml(initialTab, currentKey, cleanInitialHtml, initialBadges);

        try {
            if ('scrollRestoration' in window.history) {
                window.history.scrollRestoration = 'manual';
            }
            window.history.replaceState(
                {
                    memberShell: true,
                    url: currentKey,
                    tab: initialTab,
                    subtab: resolveSubtabKey(initialTab, window.location.href),
                    scrollY: window.scrollY,
                },
                '',
                window.location.href
            );
        } catch {
            // Ignore restricted history API contexts
        }
    }

    // Capture-phase click handler: runs BEFORE app.js progress bar listener
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }

        const invEl = e.target.closest('[data-member-invalidate]');
        if (invEl && invEl.tagName !== 'FORM') {
            const raw = invEl.getAttribute('data-member-invalidate');
            invalidateCache(raw ? raw.split(',').map((s) => s.trim()) : 'all');
        }

        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('data-no-shell') || link.hasAttribute('download')) return;
        if (link.target && link.target !== '_self') return;

        const rawHref = link.getAttribute('href');
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
            return;
        }

        const isNavTab = link.hasAttribute('data-member-tab');
        const isInsidePanel = panel.contains(link);
        if (!isNavTab && !isInsidePanel) return;

        const targetTab = resolveTabFromUrl(link.href);
        if (!targetTab) return;

        e.preventDefault();

        const targetKey = buildUrlKey(link.href);
        const isSameTabWithSubpanel = targetTab === currentTab && Boolean(panel.querySelector(`[data-subtab-panel="${targetTab}"]`));
        const isSubtabLink = link.hasAttribute('data-subtab-link');
        const isPaginationClick = isInsidePanel && !isSubtabLink && Boolean(link.closest('nav[aria-label="Navigasi halaman"]'));

        // Clicking the already active URL
        if (targetKey === currentKey) {
            if (isNavTab) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            if (isSameTabWithSubpanel) {
                const cachedSub = subtabCache.peek(targetKey);
                if (!cachedSub || isStale(cachedSub)) {
                    const subPanel = panel.querySelector(`[data-subtab-panel="${targetTab}"]`);
                    revalidateSubtabInBackground(targetTab, link.href, targetKey, cachedSub?.html ?? subPanel?.innerHTML ?? '', navSeq, subtabSeq);
                }
            } else {
                const cachedTop = cache.peek(targetKey);
                if (!cachedTop || isStale(cachedTop)) {
                    revalidateTopInBackground(link.href, targetKey, cachedTop?.html ?? panel.innerHTML, navSeq);
                }
            }
            return;
        }

        // Sub-tab switch / pagination / clear-search inside same tab -> ONLY swap list panel!
        if (isSameTabWithSubpanel) {
            navigateSubtab(targetTab, link.href, {
                scrollToSubtab: isPaginationClick,
            });
            return;
        }

        navigate(link.href, { focusPanel: isNavTab });
    }, true);

    // Intercept GET forms inside panel (e.g. booking search) & declarative form invalidation
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        if (form.hasAttribute('data-member-invalidate')) {
            const raw = form.getAttribute('data-member-invalidate');
            invalidateCache(raw ? raw.split(',').map((s) => s.trim()) : 'all');
        }

        if (e.defaultPrevented || !panel.contains(form)) return;
        if (form.hasAttribute('data-no-shell')) return;
        if ((form.method || 'GET').toUpperCase() !== 'GET') return;

        const actionUrl = form.getAttribute('action') || window.location.href;
        const targetTab = resolveTabFromUrl(actionUrl);
        if (!targetTab) return;

        e.preventDefault();
        const url = new URL(actionUrl, window.location.origin);
        const formData = new FormData(form);
        url.search = '';
        for (const [k, v] of formData.entries()) {
            const val = String(v);
            if (val !== '') {
                url.searchParams.append(k, val);
            }
        }

        if (targetTab === currentTab && panel.querySelector(`[data-subtab-panel="${targetTab}"]`)) {
            navigateSubtab(targetTab, url.href);
        } else {
            navigate(url.href);
        }
    }, true);

    // History Back / Forward synchronization
    window.addEventListener('popstate', (event) => {
        const tabFromLocation = resolveTabFromUrl(window.location.href);
        if (!tabFromLocation) {
            window.location.reload();
            return;
        }

        const restoreScrollY = event.state && event.state.memberShell && typeof event.state.scrollY === 'number'
            ? event.state.scrollY
            : 0;

        if (tabFromLocation === currentTab && panel.querySelector(`[data-subtab-panel="${tabFromLocation}"]`)) {
            navigateSubtab(tabFromLocation, window.location.href, {
                fromPopstate: true,
                restoreScrollY,
            });
            return;
        }

        navigate(window.location.href, {
            fromPopstate: true,
            restoreScrollY,
        });
    });

    // BFCache restoration (e.g. Back after cancel booking / review / profile edit)
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        invalidateCache('all', { broadcast: false });
        const key = buildUrlKey(window.location.href);
        revalidateTopInBackground(window.location.href, key, '', navSeq);
    });

    // Revalidate when returning to an idle browser tab after > 5 minutes
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            hiddenSince = Date.now();
        } else if (document.visibilityState === 'visible' && hiddenSince !== null) {
            const awayMs = Date.now() - hiddenSince;
            hiddenSince = null;
            if (awayMs > VISIBILITY_STALE_MS) {
                invalidateCache('all', { broadcast: false });
                const key = buildUrlKey(window.location.href);
                const cached = cache.peek(key);
                revalidateTopInBackground(window.location.href, key, cached?.html ?? '', navSeq);
            }
        }
    });

    // Custom DOM event hook for scripts/Alpine components
    window.addEventListener('member:invalidate', (event) => {
        const detail = event.detail || {};
        const targets = detail.tabs || detail.tab || detail.url || 'all';
        invalidateCache(targets);
    });

    const api = {
        navigate,
        navigateSubtab,
        invalidate: (targets = 'all') => invalidateCache(targets),
        clearCache: () => invalidateCache('all'),
    };
    window.MemberShell = api;

    return api;
}
