/**
 * "Feels like a native app" layer: instant navigation, loading bar, smart app bar,
 * haptics, keyboard handling, offline awareness and the installable PWA.
 * Progressive enhancement only: the site works fully without any of this.
 */
const mobile = window.matchMedia('(max-width: 767px)');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const buzz = (ms = 8) => { try { navigator.vibrate?.(ms); } catch (_) { /* unsupported */ } };

// Chrome fires this once, early. Keep the event so the install button can use it later.
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window.__deferredInstall = e;
    window.dispatchEvent(new Event('sanad:installable'));
});

// ---------------------------------------------------------------- Alpine stores
document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.store('search', {
        open: false,
        _scrollY: 0,
        show() {
            this._scrollY = window.scrollY;
            this.open = true;
            document.documentElement.classList.add('overflow-hidden');
            setTimeout(() => document.getElementById('q-mobile')?.focus({ preventScroll: true }), 120);
        },
        hide() {
            this.open = false;
            document.documentElement.classList.remove('overflow-hidden');
            window.scrollTo({ top: this._scrollY || 0, left: 0, behavior: 'auto' });
        },
    });

    Alpine.store('pwa', {
        deferred: window.__deferredInstall || null,
        standalone: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
        ios: /iphone|ipad|ipod/i.test(navigator.userAgent) || (/macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
        banner: false,
        iosHelp: false,
        eligible: false,
        ready: false,

        get canInstall() { return !this.standalone && (!!this.deferred || this.ios); },

        init() {
            window.addEventListener('sanad:installable', () => { this.deferred = window.__deferredInstall; this.maybeBanner(); });
            window.addEventListener('appinstalled', () => {
                this.deferred = null; this.standalone = true; this.banner = false;
                Alpine.store('toast').show('تم تثبيت التطبيق 🎉');
            });
            document.documentElement.classList.toggle('is-standalone', this.standalone);

            // nudge from the 2nd page view, never on the 1st, never again for 14 days after a dismissal
            const visits = Number(localStorage.getItem('sanad_visits') || 0) + 1;
            localStorage.setItem('sanad_visits', visits);
            this.eligible = visits >= 2 && Date.now() > Number(localStorage.getItem('sanad_install_snooze') || 0);
            setTimeout(() => { this.ready = true; this.maybeBanner(); }, 6000);
        },
        maybeBanner() {
            if (this.ready && this.eligible && this.canInstall && mobile.matches && document.querySelector('[data-install-banner]')) this.banner = true;
        },
        async install() {
            if (this.deferred) {
                this.deferred.prompt();
                const { outcome } = await this.deferred.userChoice;
                this.deferred = null; window.__deferredInstall = null; this.banner = false;
                if (outcome === 'dismissed') this.snooze(7);
            } else if (this.ios) {
                this.banner = false; this.iosHelp = true;
            }
        },
        dismiss() { this.banner = false; this.snooze(14); },
        snooze(days) { localStorage.setItem('sanad_install_snooze', Date.now() + days * 864e5); },
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const bar = document.getElementById('appbar');

    // ------------------------------------------------------------ top loading bar between pages
    const prog = document.createElement('div');
    prog.id = 'nav-progress';
    prog.setAttribute('aria-hidden', 'true');
    document.body.appendChild(prog);
    const start = () => { prog.className = 'is-loading'; };
    const stop = () => { prog.className = ''; };
    window.addEventListener('pageshow', stop);

    const internal = (a) => a && a.origin === location.origin && !a.hasAttribute('download') && a.target !== '_blank'
        && !(a.pathname === location.pathname && a.search === location.search && a.hash);

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (a && internal(a) && !/\.(md|txt|xml)$/.test(a.pathname)) start();
        if (a?.dataset.haptic !== undefined) buzz();
    });
    document.addEventListener('submit', (e) => { if (!e.defaultPrevented && e.target.method?.toLowerCase() === 'get') start(); });

    // ------------------------------------------------------------ back button (mobile app bar)
    document.querySelectorAll('[data-back]').forEach((b) => b.addEventListener('click', () => {
        let sameSite = false;
        try { sameSite = document.referrer && new URL(document.referrer).origin === location.origin; } catch (_) { /* ignore */ }
        if (sameSite && history.length > 1) history.back();
        else location.href = b.dataset.fallback || '/';
    }));

    // ------------------------------------------------------------ app bar: hides on scroll down, returns on scroll up (mobile)
    if (bar) {
        let last = window.scrollY, ticking = false;
        window.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                const y = window.scrollY, d = y - last;
                if (mobile.matches) {
                    if (y < 80 || d < -6) bar.classList.remove('appbar-hidden');
                    else if (d > 10) bar.classList.add('appbar-hidden');
                    root.classList.toggle('appbar-off', bar.classList.contains('appbar-hidden'));
                }
                last = y; ticking = false;
            });
        }, { passive: true });
    }

    // ------------------------------------------------------------ on-screen keyboard: get the tab bar out of the way
    const typing = (el) => el && /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) && !['checkbox', 'radio', 'button', 'submit', 'hidden'].includes(el.type);
    document.addEventListener('focusin', (e) => { if (mobile.matches && typing(e.target)) root.classList.add('kb-open'); });
    document.addEventListener('focusout', () => setTimeout(() => { if (!typing(document.activeElement)) root.classList.remove('kb-open'); }, 60));

    // ------------------------------------------------------------ connectivity
    const toast = (t, o) => window.Alpine?.store('toast').show(t, o);
    window.addEventListener('offline', () => toast('الإنترنت فصل. بعض الصفحات هتفضل شغالة.', { error: true }));
    window.addEventListener('online', () => toast('رجع الاتصال ✓'));

    // ------------------------------------------------------------ prefetch fallback for browsers without Speculation Rules (Safari / Firefox)
    if (!(HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) && !navigator.connection?.saveData) {
        const seen = new Set();
        const skip = /^\/(cart|checkout|order|admin|livewire|shipping|offline)|\.(md|txt|xml)$/;
        const warm = (e) => {
            const a = e.target.closest?.('a[href]');
            if (!a || a.origin !== location.origin || seen.has(a.href) || skip.test(a.pathname) || a.target === '_blank') return;
            seen.add(a.href);
            const l = document.createElement('link');
            l.rel = 'prefetch'; l.href = a.href; l.as = 'document';
            document.head.appendChild(l);
        };
        document.addEventListener('touchstart', warm, { passive: true });
        document.addEventListener('mouseover', warm, { passive: true });
    }

    // ------------------------------------------------------------ pull to refresh (installed app has no browser reload button)
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    if (standalone && 'ontouchstart' in window) {
        const ptr = document.createElement('div');
        ptr.id = 'ptr';
        ptr.setAttribute('aria-hidden', 'true');
        ptr.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>';
        document.body.appendChild(ptr);
        const MAX = 110, TRIGGER = 72;
        let y0 = null, pull = 0;
        const set = (d) => {
            pull = d;
            ptr.style.setProperty('--pull', `${Math.min(d, MAX)}px`);
            ptr.style.setProperty('--turn', `${d * 2.6}deg`);
            ptr.classList.toggle('is-ready', d >= TRIGGER);
        };
        const blocked = (el) => root.classList.contains('overflow-hidden') || el.closest('[role="dialog"], input, textarea, select, video, .overflow-x-auto, .overflow-y-auto');
        document.addEventListener('touchstart', (e) => {
            y0 = (window.scrollY <= 0 && e.touches.length === 1 && !blocked(e.target)) ? e.touches[0].clientY : null;
        }, { passive: true });
        document.addEventListener('touchmove', (e) => {
            if (y0 === null) return;
            const d = (e.touches[0].clientY - y0) * 0.5;
            if (d <= 0 || window.scrollY > 0) { if (pull) set(0); return; }
            if (pull < TRIGGER && d >= TRIGGER) buzz(10);
            ptr.classList.add('is-pulling');
            set(d);
        }, { passive: true });
        const end = () => {
            if (y0 === null) return;
            y0 = null;
            ptr.classList.remove('is-pulling');
            if (pull >= TRIGGER) {
                ptr.classList.add('is-refreshing');
                set(TRIGGER);
                start();
                location.reload();
            } else set(0);
        };
        document.addEventListener('touchend', end, { passive: true });
        document.addEventListener('touchcancel', end, { passive: true });
    }

    if (reduceMotion) root.classList.add('reduce-motion');

    const progress = document.querySelector('[data-look-progress]');
    const topBtn = document.querySelector('[data-look-top]');
    const header = document.querySelector('[data-look-header]');
    const onScroll = () => {
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const ratio = Math.min(1, window.scrollY / max);
        if (progress) progress.style.width = (ratio * 100) + '%';
        if (topBtn) topBtn.classList.toggle('is-on', window.scrollY > 480);
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    topBtn?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));
});

// ---------------------------------------------------------------- service worker (offline + speed)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => { /* http / blocked: fine */ });
    });
}
