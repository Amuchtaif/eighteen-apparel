/**
 * Eighteen ERP — Realtime Notification Engine, Web Audio Chime & Alpine Bell Controller
 * - 5-second non-blocking delta polling (?since_id=) + instant visibility/focus refresh
 * - Cross-tab synchronization via BroadcastChannel
 * - Pleasant Web Audio synthesized notification chime with autoplay unlock & mute toggle
 * - Triggers live toast + sound + pulsing red dot when new notifications arrive while web is open
 * - Supports per-card "Tandai sudah dibaca" without leaving the current page
 */
(function () {
    'use strict';

    const SOUND_PREF_KEY = 'eighteen_notif_sound';
    const SOUND_DEBOUNCE_KEY = 'eighteen_notif_last_sound_ts';
    const CHANNEL_NAME = 'eighteen_notifications_sync';
    const POLL_INTERVAL_MS = 5000;

    let audioCtx = null;
    let audioUnlocked = false;

    function getBaseUrl() {
        const meta = document.querySelector('meta[name="app-base-url"]');
        return (meta ? meta.content : '').replace(/\/+$/, '');
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function ensureAudioContext() {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) {
            try {
                audioCtx = new Ctx();
            } catch (e) {
                return null;
            }
        }
        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(function () {});
        }
        return audioCtx;
    }

    function unlockAudioOnGesture() {
        if (audioUnlocked) return;
        const unlock = function () {
            const ctx = ensureAudioContext();
            if (ctx && ctx.state === 'running') {
                audioUnlocked = true;
                window.removeEventListener('pointerdown', unlock, true);
                window.removeEventListener('keydown', unlock, true);
                window.removeEventListener('touchstart', unlock, true);
            }
        };
        window.addEventListener('pointerdown', unlock, { capture: true, passive: true });
        window.addEventListener('keydown', unlock, { capture: true, passive: true });
        window.addEventListener('touchstart', unlock, { capture: true, passive: true });
    }

    function isSoundEnabled() {
        try {
            return localStorage.getItem(SOUND_PREF_KEY) !== 'off';
        } catch (e) {
            return true;
        }
    }

    function setSoundEnabled(enabled) {
        try {
            localStorage.setItem(SOUND_PREF_KEY, enabled ? 'on' : 'off');
        } catch (e) {
            // Ignore storage errors
        }
    }

    function playNotificationSound(notifType, forcePlay) {
        if (!forcePlay && !isSoundEnabled()) return false;

        // Cross-tab deduplication so multiple open tabs don't play simultaneously
        if (!forcePlay) {
            try {
                const now = Date.now();
                const last = Number(localStorage.getItem(SOUND_DEBOUNCE_KEY) || '0');
                if (now - last < 1400) {
                    return false;
                }
                localStorage.setItem(SOUND_DEBOUNCE_KEY, String(now));
            } catch (e) {
                // Ignore storage errors
            }
        }

        const ctx = ensureAudioContext();
        if (!ctx) return false;

        try {
            if (ctx.state === 'suspended') {
                ctx.resume().catch(function () {});
            }

            const now = ctx.currentTime + 0.015;
            const master = ctx.createGain();
            master.gain.setValueAtTime(0.0001, now);
            master.gain.linearRampToValueAtTime(0.22, now + 0.02);
            master.gain.exponentialRampToValueAtTime(0.0001, now + 0.52);
            master.connect(ctx.destination);

            // Distinct pleasant glass chime notes (warm alert for revision, bright ascending for workflow)
            const notes = notifType === 'revision'
                ? [
                    { freq: 880.0, start: 0.0, dur: 0.16, wave: 'triangle' },
                    { freq: 698.46, start: 0.14, dur: 0.24, wave: 'sine' },
                ]
                : [
                    { freq: 783.99, start: 0.0, dur: 0.13, wave: 'sine' },
                    { freq: 1046.5, start: 0.10, dur: 0.16, wave: 'sine' },
                    { freq: 1318.51, start: 0.21, dur: 0.25, wave: 'triangle' },
                ];

            notes.forEach(function (n) {
                const osc = ctx.createOscillator();
                const g = ctx.createGain();
                osc.type = n.wave;
                osc.frequency.setValueAtTime(n.freq, now + n.start);

                g.gain.setValueAtTime(0.0001, now + n.start);
                g.gain.linearRampToValueAtTime(0.85, now + n.start + 0.015);
                g.gain.exponentialRampToValueAtTime(0.0001, now + n.start + n.dur);

                osc.connect(g);
                g.connect(master);

                osc.start(now + n.start);
                osc.stop(now + n.start + n.dur + 0.02);
            });

            return true;
        } catch (e) {
            return false;
        }
    }

    function mapNotifToToastType(notifType) {
        switch (notifType) {
            case 'approved':
            case 'delivery':
                return 'success';
            case 'revision':
                return 'warning';
            default:
                return 'info';
        }
    }

    async function markNotificationReadRequest(notificationId) {
        try {
            const res = await fetch(`${getBaseUrl()}/notifications/${encodeURIComponent(notificationId)}/read`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (!res.ok) return null;
            return await res.json();
        } catch (e) {
            return null;
        }
    }

    // Global helper so live notification toasts can mark read and navigate cleanly
    window.EighteenNotif = {
        playSound: playNotificationSound,
        isSoundEnabled: isSoundEnabled,
        async markReadAndGo(notificationId, link) {
            if (notificationId) {
                await markNotificationReadRequest(notificationId);
                try {
                    if (typeof BroadcastChannel !== 'undefined') {
                        const bc = new BroadcastChannel(CHANNEL_NAME);
                        bc.postMessage({ action: 'read', id: Number(notificationId) });
                        bc.close();
                    }
                } catch (e) {
                    // Ignore BroadcastChannel errors
                }
            }
            if (link) {
                window.location.href = link;
            }
        }
    };

    unlockAudioOnGesture();

    document.addEventListener('alpine:init', function () {
        Alpine.data('notificationBell', function (initialUnread = 0, userId = 0) {
            const uid = Number(userId) || 0;
            const seenKey = `eighteen_notif_last_id_${uid}`;
            const toastedKey = `eighteen_notif_toasted_${uid}`;

            return {
                open: false,
                loading: false,
                loaded: false,
                markingAll: false,
                markingIds: {},
                unreadCount: Math.max(0, Number(initialUnread) || 0),
                ringing: false,
                soundEnabled: isSoundEnabled(),
                items: [],
                lastSeenId: 0,
                baselineInitialized: false,
                pollTimer: null,
                isFetching: false,
                lastFocusPollAt: 0,
                channel: null,
                _visibilityHandler: null,
                _focusHandler: null,

                baseUrl() {
                    return getBaseUrl();
                },
                csrfToken() {
                    return getCsrfToken();
                },
                readStoredSeenState() {
                    try {
                        const raw = sessionStorage.getItem(seenKey);
                        if (raw === null) return { initialized: false, id: 0 };
                        return { initialized: true, id: Math.max(0, Number(raw) || 0) };
                    } catch (e) {
                        return { initialized: false, id: 0 };
                    }
                },
                writeStoredSeenId(id) {
                    const clean = Math.max(0, Number(id) || 0);
                    if (!this.baselineInitialized || clean > this.lastSeenId) {
                        this.lastSeenId = clean;
                    }
                    this.baselineInitialized = true;
                    try {
                        sessionStorage.setItem(seenKey, String(this.lastSeenId));
                    } catch (e) {
                        // Ignore storage errors
                    }
                },
                getToastedIds() {
                    try {
                        const raw = JSON.parse(sessionStorage.getItem(toastedKey) || '[]');
                        return Array.isArray(raw) ? raw.map(Number) : [];
                    } catch (e) {
                        return [];
                    }
                },
                rememberToastedIds(ids) {
                    try {
                        const existing = this.getToastedIds();
                        const merged = Array.from(new Set(existing.concat(ids.map(Number)))).slice(-60);
                        sessionStorage.setItem(toastedKey, JSON.stringify(merged));
                    } catch (e) {
                        // Ignore storage errors
                    }
                },

                init() {
                    this.soundEnabled = isSoundEnabled();
                    const stored = this.readStoredSeenState();
                    this.baselineInitialized = stored.initialized;
                    this.lastSeenId = stored.id;

                    // Initial load (detects unseen arrivals across page navigation, or sets baseline on first visit)
                    this.fetchNotifications(true, true);

                    // Fast 5-second realtime polling while tab is active
                    this.pollTimer = setInterval(() => {
                        if (!document.hidden) {
                            this.fetchNotifications(true, false);
                        }
                    }, POLL_INTERVAL_MS);

                    // Immediate sync when returning to the browser tab
                    this._visibilityHandler = () => {
                        if (!document.hidden) {
                            this.fetchNotifications(true, false);
                        }
                    };
                    this._focusHandler = () => {
                        const now = Date.now();
                        if (now - this.lastFocusPollAt > 2000) {
                            this.lastFocusPollAt = now;
                            this.fetchNotifications(true, false);
                        }
                    };
                    document.addEventListener('visibilitychange', this._visibilityHandler);
                    window.addEventListener('focus', this._focusHandler);

                    // Cross-tab synchronization
                    if (typeof BroadcastChannel !== 'undefined') {
                        try {
                            this.channel = new BroadcastChannel(CHANNEL_NAME);
                            this.channel.onmessage = (event) => {
                                const msg = event && event.data ? event.data : null;
                                if (!msg) return;
                                if (msg.action === 'read' && msg.id) {
                                    const target = this.items.find(i => Number(i.id) === Number(msg.id));
                                    if (target && !target.is_read) {
                                        target.is_read = true;
                                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                                    }
                                    if (typeof msg.unread_count === 'number') {
                                        this.unreadCount = Math.max(0, msg.unread_count);
                                    }
                                } else if (msg.action === 'read_all') {
                                    this.items = this.items.map(i => ({ ...i, is_read: true }));
                                    this.unreadCount = 0;
                                } else if (msg.action === 'sound_toggle') {
                                    this.soundEnabled = !!msg.enabled;
                                }
                            };
                        } catch (e) {
                            this.channel = null;
                        }
                    }
                },

                destroy() {
                    if (this.pollTimer) {
                        clearInterval(this.pollTimer);
                        this.pollTimer = null;
                    }
                    if (this._visibilityHandler) {
                        document.removeEventListener('visibilitychange', this._visibilityHandler);
                    }
                    if (this._focusHandler) {
                        window.removeEventListener('focus', this._focusHandler);
                    }
                    if (this.channel) {
                        try { this.channel.close(); } catch (e) {}
                        this.channel = null;
                    }
                },

                toggle() {
                    this.open = !this.open;
                    if (this.open) {
                        this.fetchNotifications(false, false);
                    }
                },

                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    setSoundEnabled(this.soundEnabled);
                    if (this.soundEnabled) {
                        playNotificationSound('workflow', true);
                    }
                    if (this.channel) {
                        try {
                            this.channel.postMessage({ action: 'sound_toggle', enabled: this.soundEnabled });
                        } catch (e) {}
                    }
                },

                async fetchNotifications(silent = false, isInitialLoad = false) {
                    if (this.isFetching && silent) return;
                    this.isFetching = true;
                    if (!silent) {
                        this.loading = true;
                    }
                    try {
                        const query = this.baselineInitialized ? `?since_id=${encodeURIComponent(this.lastSeenId)}` : '';
                        const res = await fetch(`${this.baseUrl()}/notifications${query}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                            cache: 'no-store',
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (!data || !data.success) return;

                        const incomingItems = Array.isArray(data.notifications) ? data.notifications : [];
                        const serverLatestId = Math.max(0, Number(data.latest_id ?? 0));
                        const deltaNew = Array.isArray(data.new_notifications) ? data.new_notifications : [];

                        this.items = incomingItems;
                        this.unreadCount = Math.max(0, Number(data.unread_count ?? 0));
                        this.loaded = true;

                        if (!this.baselineInitialized) {
                            // First load in this browser session: establish baseline (even when 0!) without replaying old backlog
                            this.writeStoredSeenId(serverLatestId);
                        } else if (deltaNew.length > 0) {
                            const maxNewId = Math.max(serverLatestId, ...deltaNew.map(n => Number(n.id) || 0));
                            this.writeStoredSeenId(maxNewId);
                            this.handleIncomingRealtime(deltaNew);
                        } else if (serverLatestId > this.lastSeenId) {
                            this.writeStoredSeenId(serverLatestId);
                        }
                    } catch (e) {
                        // Ignore transient polling/network errors
                    } finally {
                        this.isFetching = false;
                        if (!silent) {
                            this.loading = false;
                        }
                    }
                },

                handleIncomingRealtime(newItems) {
                    const alreadyToasted = new Set(this.getToastedIds());
                    const fresh = newItems.filter(n => !alreadyToasted.has(Number(n.id)));
                    if (fresh.length === 0) return;

                    this.rememberToastedIds(fresh.map(n => Number(n.id)));

                    // Animate bell ring
                    this.ringing = false;
                    setTimeout(() => {
                        this.ringing = true;
                        setTimeout(() => { this.ringing = false; }, 950);
                    }, 10);

                    // Play crisp notification sound once per batch
                    const latestItem = fresh[fresh.length - 1];
                    playNotificationSound(latestItem ? latestItem.type : 'workflow', false);

                    // Fire live toast notifications on screen
                    const toShow = fresh.slice(-3);
                    toShow.forEach((n) => {
                        window.dispatchEvent(new CustomEvent('app:toast', {
                            detail: {
                                title: n.title || 'Notifikasi Baru',
                                message: n.message || '',
                                type: mapNotifToToastType(n.type),
                                duration: 7000,
                                link: n.link || null,
                                notificationId: Number(n.id) || null,
                                isRealtimeNotif: true,
                            }
                        }));
                    });

                    if (fresh.length > 3) {
                        window.dispatchEvent(new CustomEvent('app:toast', {
                            detail: {
                                title: 'Notifikasi Baru',
                                message: `Terdapat ${fresh.length - 3} notifikasi baru lainnya di lonceng notifikasi.`,
                                type: 'info',
                                duration: 5500,
                            }
                        }));
                    }
                },

                async markSingleRead(item) {
                    if (!item || item.is_read || this.markingIds[item.id]) return;
                    this.markingIds = { ...this.markingIds, [item.id]: true };

                    // Optimistic UI update
                    item.is_read = true;
                    this.unreadCount = Math.max(0, this.unreadCount - 1);

                    try {
                        const data = await markNotificationReadRequest(item.id);
                        if (data && typeof data.unread_count === 'number') {
                            this.unreadCount = Math.max(0, data.unread_count);
                        }
                        if (this.channel) {
                            try {
                                this.channel.postMessage({
                                    action: 'read',
                                    id: Number(item.id),
                                    unread_count: this.unreadCount
                                });
                            } catch (e) {}
                        }
                    } finally {
                        const next = { ...this.markingIds };
                        delete next[item.id];
                        this.markingIds = next;
                    }
                },

                async openNotification(item) {
                    if (!item) return;
                    if (!item.is_read) {
                        await this.markSingleRead(item);
                    }
                    this.open = false;
                    if (item.link) {
                        window.location.href = item.link;
                    }
                },

                async markAllRead() {
                    if (this.unreadCount <= 0 || this.markingAll) return;
                    this.markingAll = true;
                    try {
                        const res = await fetch(`${this.baseUrl()}/notifications/read-all`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });
                        if (res.ok) {
                            this.items = this.items.map(item => ({ ...item, is_read: true }));
                            this.unreadCount = 0;
                            if (this.channel) {
                                try {
                                    this.channel.postMessage({ action: 'read_all' });
                                } catch (e) {}
                            }
                        }
                    } catch (e) {
                        // Ignore transient failures
                    } finally {
                        this.markingAll = false;
                    }
                },

                iconWrapClass(type) {
                    switch (type) {
                        case 'assignment':
                            return 'bg-blue-50 text-[#005BB5] border-blue-200/70';
                        case 'claim':
                            return 'bg-indigo-50 text-indigo-700 border-indigo-200/70';
                        case 'submitted':
                            return 'bg-amber-50 text-amber-700 border-amber-200/70';
                        case 'approved':
                            return 'bg-emerald-50 text-emerald-700 border-emerald-200/70';
                        case 'stage_ready':
                            return 'bg-sky-50 text-sky-700 border-sky-200/70';
                        case 'revision':
                            return 'bg-red-50 text-red-700 border-red-200/70';
                        case 'delivery':
                            return 'bg-emerald-50 text-emerald-700 border-emerald-200/70';
                        default:
                            return 'bg-slate-100 text-slate-600 border-slate-200/80';
                    }
                },

                iconClass(type) {
                    switch (type) {
                        case 'assignment':
                            return 'fa-user-tag';
                        case 'claim':
                            return 'fa-hand-pointer';
                        case 'submitted':
                            return 'fa-clipboard-check';
                        case 'approved':
                            return 'fa-circle-check';
                        case 'stage_ready':
                            return 'fa-bolt';
                        case 'revision':
                            return 'fa-rotate-left';
                        case 'delivery':
                            return 'fa-truck-fast';
                        default:
                            return 'fa-bell';
                    }
                }
            };
        });
    });
})();
