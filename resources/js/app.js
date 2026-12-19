import axios from 'axios';
import Alpine from 'alpinejs';
import './app-shell';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content;

const fbq = (...args) => window.fbq && window.fbq(...args);

// Must be defined before Alpine.start(): x-text expressions call it during init.
window.money = window.egp = (n) => (n == null || Number.isNaN(n) ? 'اسأل عن السعر' : Number(n).toLocaleString('en-US') + (window.SANAD_MONEY_SUFFIX || ' ج'));

document.addEventListener('alpine:init', () => {
    // ------------------------------------------------------------ audience (male / female gate)
    Alpine.store('audience', {
        value: null,
        needsGate: false,
        init() {
            let saved = null;
            try { saved = localStorage.getItem('sanad_audience'); } catch (_) { /* private mode */ }
            const fromBody = document.body?.dataset?.audience || '';
            this.value = (saved === 'male' || saved === 'female') ? saved
                : (fromBody === 'male' || fromBody === 'female') ? fromBody
                : null;
            this.needsGate = !this.value;
            if (this.value) this.apply(this.value, false);
            if (this.needsGate) document.documentElement.classList.add('overflow-hidden');
        },
        apply(value, persist = true) {
            this.value = value;
            const html = document.documentElement;
            html.dataset.audience = value;
            html.classList.toggle('audience-female', value === 'female');
            html.classList.toggle('audience-male', value === 'male');
            html.classList.toggle('theme-femme', value === 'female');
            const meta = document.querySelector('meta[name="theme-color"]');
            if (meta) meta.setAttribute('content', value === 'female' ? '#F6E8EC' : (html.classList.contains('theme-light') ? '#F2F0EA' : '#141F16'));
            if (!persist) return;
            try { localStorage.setItem('sanad_audience', value); } catch (_) { /* ignore */ }
            document.cookie = `sanad_audience=${value};path=/;max-age=31536000;SameSite=Lax`;
        },
        choose(value) {
            if (value !== 'male' && value !== 'female') return;
            this.apply(value, true);
            this.needsGate = false;
            document.documentElement.classList.remove('overflow-hidden');
            if (navigator.vibrate) navigator.vibrate(10);
            // Reload so Blade benefits / usage / home copy match the choice.
            window.location.reload();
        },
        switchTo(value) {
            if (value === this.value) return;
            this.choose(value);
        },
    });

    // ------------------------------------------------------------ cart + toast (global)
    Alpine.store('cart', {
        count: Number(document.body.dataset.cart || 0),
        busy: null,
        init() {
            // installed app: cart count on the home-screen icon, like a native shopping app
            if (!('setAppBadge' in navigator)) return;
            Alpine.effect(() => {
                const n = this.count;
                (n ? navigator.setAppBadge(n) : navigator.clearAppBadge()).catch(() => { /* not installed */ });
            });
        },
        async add(variantId, qty = 1) {
            this.busy = variantId;
            try {
                const { data } = await axios.post('/cart/add', { variant_id: variantId, qty });
                this.count = data.cart.count;
                Alpine.store('toast').show(data.message, { action: 'السلة', href: '/cart' });
                if (navigator.vibrate) navigator.vibrate(12);
                fbq('track', 'AddToCart', data.pixel);
                return true;
            } catch (e) {
                Alpine.store('toast').show(e.response?.data?.message || 'حصلت مشكلة، جرّب تاني', { error: true });
                return false;
            } finally {
                this.busy = null;
            }
        },
    });

    Alpine.store('toast', {
        text: '', action: null, href: null, error: false, open: false, t: null,
        show(text, { action = null, href = null, error = false } = {}) {
            Object.assign(this, { text, action, href, error, open: true });
            clearTimeout(this.t);
            this.t = setTimeout(() => (this.open = false), 3200);
        },
    });

    Alpine.store('wishlist', {
        items: [],
        init() {
            try { this.items = JSON.parse(localStorage.getItem('sanad_wishlist') || '[]'); } catch (_) { this.items = []; }
        },
        persist() { localStorage.setItem('sanad_wishlist', JSON.stringify(this.items)); },
        has(id) { return this.items.some((x) => Number(x.id) === Number(id)); },
        toggle(item) {
            if (!item?.id) return;
            if (this.has(item.id)) this.items = this.items.filter((x) => Number(x.id) !== Number(item.id));
            else this.items.unshift({ id: item.id, name: item.name, slug: item.slug, cover: item.cover, price: item.price ?? null });
            this.persist();
            Alpine.store('toast').show(this.has(item.id) ? 'اتضاف للمفضلة' : 'اتشال من المفضلة', { action: 'المفضلة', href: '/wishlist' });
        },
        shareText() {
            if (!this.items.length) return 'مفضلات سند فاضية حاليًا.';
            const lines = this.items.slice(0, 12).map((x, i) => `${i + 1}. ${x.name} — ${location.origin}/p/${x.slug}`);
            return `مفضلاتي من سند:\n${lines.join('\n')}\n${location.origin}/wishlist`;
        },
        async share() {
            const text = this.shareText();
            if (navigator.share) {
                try { await navigator.share({ title: 'مفضلات سند', text }); return; } catch (_) { /* fall through */ }
            }
            window.sanadCopy(text, 'اتنسخ رابط المفضلة');
        },
    });

    // ------------------------------------------------------------ experience pack (a11y + recent + coach)
    Alpine.store('experience', {
        panelOpen: false,
        recentOpen: false,
        coachOpen: false,
        coachStep: 0,
        showTop: false,
        hideSeasonal: false,
        font: 'md',
        contrast: false,
        reduceMotion: false,
        recent: [],
        exitArmed: false,
        coachTips: [
            { title: 'بحث بالعامية', body: 'اكتب هدفك زي «طاقة» أو «هضم» — البحث الذكي بيفهم ويقترح.' },
            { title: 'رجالة أو ستات', body: 'بدّل العرض من الأيقونة فوق عشان الفوايد وطريقة الاستخدام تناسبك.' },
            { title: 'اطلب براحتك', body: 'اطلب سريع من الموقع أو واتساب — والدفع عند الاستلام.' },
        ],
        init() {
            try {
                this.font = localStorage.getItem('sanad_a11y_font') || 'md';
                this.contrast = localStorage.getItem('sanad_a11y_contrast') === '1';
                this.reduceMotion = localStorage.getItem('sanad_a11y_motion') === '1'
                    || matchMedia('(prefers-reduced-motion: reduce)').matches;
                this.recent = JSON.parse(localStorage.getItem('sanad_recent') || '[]');
                if (!Array.isArray(this.recent)) this.recent = [];
            } catch (_) { this.recent = []; }
            this.applyA11y();
            if (!localStorage.getItem('sanad_coach_done')) {
                setTimeout(() => { this.coachOpen = true; }, 1200);
            }
            const onScroll = () => {
                const doc = document.documentElement;
                const max = doc.scrollHeight - window.innerHeight;
                const pct = max > 0 ? Math.min(1, window.scrollY / max) : 0;
                const bar = document.querySelector('[data-xp-progress] > span');
                if (bar) bar.style.transform = `scaleX(${pct})`;
                const tall = doc.scrollHeight > window.innerHeight * 1.5;
                document.querySelector('[data-xp-progress]')?.classList.toggle('is-on', tall && window.scrollY > 8);
                this.showTop = window.scrollY > 600;
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            window.addEventListener('keydown', (e) => {
                if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(e.target?.tagName || '')) {
                    e.preventDefault();
                    Alpine.store('search')?.show?.();
                }
            });
            this.hydrateForms();
            this.trackProductRecent();
            this.bindExitIntent();
            window.addEventListener('sanad:open-concierge', () => this.askPage());
            this.enhanceGlossary();
        },
        async enhanceGlossary() {
            const nodes = document.querySelectorAll('[data-glossary-scope]');
            if (!nodes.length) return;
            let items = {};
            try {
                const { data } = await axios.get('/experience/glossary');
                items = data.items || {};
            } catch (_) { return; }
            const terms = Object.keys(items).sort((a, b) => b.length - a.length);
            if (!terms.length) return;
            nodes.forEach((root) => {
                const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
                    acceptNode(node) {
                        if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                        if (node.parentElement?.closest('a, button, script, style, .geo-answer-box')) return NodeFilter.FILTER_REJECT;
                        return NodeFilter.FILTER_ACCEPT;
                    },
                });
                const textNodes = [];
                while (walker.nextNode()) textNodes.push(walker.currentNode);
                textNodes.forEach((node) => {
                    let html = node.nodeValue;
                    let changed = false;
                    terms.forEach((term) => {
                        if (!html.includes(term)) return;
                        const safe = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                        html = html.replace(new RegExp(safe, 'g'), `<abbr class="xp-gloss" title="${items[term].replace(/"/g, '&quot;')}">${term}</abbr>`);
                        changed = true;
                    });
                    if (!changed) return;
                    const wrap = document.createElement('span');
                    wrap.innerHTML = html;
                    node.parentNode?.replaceChild(wrap, node);
                });
            });
        },
        applyA11y() {
            const h = document.documentElement;
            h.classList.toggle('a11y-lg', this.font === 'lg');
            h.classList.toggle('a11y-xl', this.font === 'xl');
            h.classList.toggle('a11y-contrast', this.contrast);
            h.classList.toggle('a11y-reduce-motion', this.reduceMotion);
        },
        setFont(size) {
            this.font = size;
            localStorage.setItem('sanad_a11y_font', size);
            this.applyA11y();
        },
        toggleContrast() {
            this.contrast = !this.contrast;
            localStorage.setItem('sanad_a11y_contrast', this.contrast ? '1' : '0');
            this.applyA11y();
        },
        toggleMotion() {
            this.reduceMotion = !this.reduceMotion;
            localStorage.setItem('sanad_a11y_motion', this.reduceMotion ? '1' : '0');
            this.applyA11y();
        },
        togglePanel() { this.panelOpen = !this.panelOpen; },
        openRecent() { this.panelOpen = false; this.recentOpen = true; },
        rememberRecent(item) {
            if (!item?.id || !item.slug) return;
            this.recent = [
                { id: item.id, name: item.name, slug: item.slug, cover: item.cover || '', at: Date.now() },
                ...this.recent.filter((x) => Number(x.id) !== Number(item.id)),
            ].slice(0, 12);
            try { localStorage.setItem('sanad_recent', JSON.stringify(this.recent)); } catch (_) { /* ignore */ }
        },
        trackProductRecent() {
            const el = document.querySelector('[data-recent-product]');
            if (!el) return;
            try {
                this.rememberRecent(JSON.parse(el.getAttribute('data-recent-product')));
            } catch (_) { /* ignore */ }
        },
        askPage() {
            this.panelOpen = false;
            const title = document.title || 'الصفحة دي';
            const draft = `عندي سؤال عن: ${title}`;
            const root = document.querySelector('[x-data*="smartConcierge"]');
            if (root && root._x_dataStack?.[0]) {
                const c = root._x_dataStack[0];
                c.open = true;
                c.draft = draft;
                return;
            }
            window.location.href = `/smart?q=${encodeURIComponent(draft)}`;
        },
        nextCoach() {
            if (this.coachStep >= 2) return this.skipCoach();
            this.coachStep += 1;
        },
        skipCoach() {
            this.coachOpen = false;
            localStorage.setItem('sanad_coach_done', '1');
        },
        hydrateForms() {
            let mem = {};
            try { mem = JSON.parse(localStorage.getItem('sanad_form_memory') || '{}'); } catch (_) { mem = {}; }
            const fill = (sel, val) => {
                document.querySelectorAll(sel).forEach((el) => {
                    if (el && !el.value && val) el.value = val;
                });
            };
            fill('input[name="name"], input[autocomplete="name"]', mem.name);
            fill('input[name="phone"], input[autocomplete="tel"]', mem.phone);
            document.addEventListener('change', (e) => {
                const t = e.target;
                if (!(t instanceof HTMLInputElement)) return;
                if (t.name === 'name' || t.autocomplete === 'name') mem.name = t.value.trim();
                if (t.name === 'phone' || t.autocomplete === 'tel') mem.phone = t.value.trim();
                try { localStorage.setItem('sanad_form_memory', JSON.stringify(mem)); } catch (_) { /* ignore */ }
            });
        },
        bindExitIntent() {
            if (matchMedia('(pointer: coarse)').matches) return;
            if (sessionStorage.getItem('sanad_exit_wa')) return;
            document.addEventListener('mouseout', (e) => {
                if (this.exitArmed || e.clientY > 12 || e.relatedTarget) return;
                this.exitArmed = true;
                sessionStorage.setItem('sanad_exit_wa', '1');
                Alpine.store('toast').show('محتاج مساعدة؟ كلمنا واتساب', {
                    action: 'واتساب',
                    href: document.querySelector('a[aria-label="كلمنا واتساب"], a[aria-label="واتساب"]')?.href || '/contact',
                });
            });
        },
    });

    window.sanadCopy = async (text, toastMsg = 'اتنسخ') => {
        try {
            await navigator.clipboard.writeText(String(text || ''));
            Alpine.store('toast').show(toastMsg);
            return true;
        } catch (_) {
            Alpine.store('toast').show('مش قدرنا ننسخ، انسخ يدوي', { error: true });
            return false;
        }
    };

    // ------------------------------------------------------------ quick order bottom sheet
    Alpine.store('quick', {
        open: false, item: null, qty: 1, sending: false, errors: {}, quote: null,
        selectedPairs: [],
        form: { name: '', phone: '', governorate_id: '', address: '', website: '' },
        show(item) {
            this.item = item; this.qty = 1; this.errors = {}; this.quote = null; this.open = true;
            this.selectedPairs = (item.pair_offers || []).map((p) => p.variant_id);
            this._scrollY = window.scrollY;
            const saved = JSON.parse(localStorage.getItem('sanad_customer') || '{}');
            Object.assign(this.form, saved);
            document.documentElement.classList.add('overflow-hidden');
            fbq('track', 'InitiateCheckout', { content_ids: [String(item.id)], value: item.price, currency: window.SANAD_CURRENCY || 'LYD' });
            if (this.form.governorate_id) this.requote();
        },
        pickWeight(w) {
            if (!this.item || !w) return;
            this.item = {
                ...this.item,
                id: w.id,
                price: w.price,
                variant: w.variant,
                wa: w.wa,
                image: w.image || this.item.image,
                is_offer: !!w.is_offer,
            };
            this.requote();
        },
        togglePair(id) {
            const n = Number(id);
            if (this.selectedPairs.includes(n)) {
                this.selectedPairs = this.selectedPairs.filter((x) => x !== n);
            } else {
                this.selectedPairs = [...this.selectedPairs, n];
            }
            this.requote();
        },
        get pairLines() {
            return (this.item?.pair_offers || []).filter((p) => this.selectedPairs.includes(p.variant_id));
        },
        get pairTotal() {
            return this.pairLines.reduce((a, p) => a + (p.price || 0) * (p.qty || 1), 0);
        },
        get productsTotal() {
            return ((this.item?.price || 0) * this.qty) + this.pairTotal;
        },
        close() {
            this.open = false;
            document.documentElement.classList.remove('overflow-hidden');
            if (typeof this._scrollY === 'number') window.scrollTo({ top: this._scrollY, left: 0, behavior: 'auto' });
        },
        async requote() {
            if (!this.form.governorate_id || !this.item) return;
            const { data } = await axios.get('/shipping', {
                params: {
                    governorate_id: this.form.governorate_id,
                    variant_id: this.item.id,
                    qty: this.qty,
                    pair_variant_ids: this.selectedPairs,
                },
            });
            this.quote = data;
        },
        async submit() {
            if (this.sending || !this.item) return;
            this.sending = true; this.errors = {};
            try {
                const { data } = await axios.post('/quick-order', {
                    ...this.form,
                    variant_id: this.item.id,
                    qty: this.qty,
                    pair_variant_ids: this.selectedPairs,
                });
                const { website, ...keep } = this.form;
                localStorage.setItem('sanad_customer', JSON.stringify(keep));
                window.location = data.redirect;
            } catch (e) {
                if (e.response?.status === 422) {
                    this.errors = e.response.data.errors || {};
                    if (!Object.keys(this.errors).length && e.response.data.message) {
                        Alpine.store('toast').show(e.response.data.message, { error: true });
                    }
                } else if (e.response?.status === 429) {
                    Alpine.store('toast').show('استنى شوية وجرّب تاني — في طلبات كتير من نفس الشبكة', { error: true });
                } else {
                    Alpine.store('toast').show('حصلت مشكلة في الاتصال، جرّب تاني أو اطلب واتساب', { error: true });
                }
                this.sending = false;
                window.dispatchEvent(new CustomEvent('sanad:swipe-reset'));
            }
        },
    });

    // ------------------------------------------------------------ swipe-to-confirm (order submit)
    Alpine.data('swipeConfirm', () => ({
        progress: 0,
        dragging: false,
        locked: false,
        threshold: 0.9,
        _max: 0,
        _rtl: true,
        _startX: 0,
        _startProg: 0,
        get pct() { return `${Math.round(this.progress * 100)}%`; },
        get knobStyle() {
            const travel = Math.max(0, this._max) * this.progress;
            return this._rtl
                ? `transform: translateX(${-travel}px)`
                : `transform: translateX(${travel}px)`;
        },
        measure() {
            const track = this.$refs.track;
            const knob = this.$refs.knob;
            if (!track || !knob) return;
            this._rtl = getComputedStyle(track).direction === 'rtl';
            this._max = Math.max(0, track.clientWidth - knob.offsetWidth - 8);
        },
        isDisabled() {
            const v = this.$el.getAttribute('data-disabled');
            return v === '' || v === 'true' || v === '1';
        },
        onDown(e) {
            // pointerdown + touchstart can both fire; ignore the second so we
            // don't stack listeners and accidentally confirm twice.
            if (this.locked || this.isDisabled() || this.dragging) return;
            e.preventDefault();
            this.measure();
            this.dragging = true;
            this._startX = (e.touches?.[0] || e).clientX;
            this._startProg = this.progress;
            window.addEventListener('pointermove', this._onMove);
            window.addEventListener('pointerup', this._onUp);
            window.addEventListener('pointercancel', this._onUp);
            window.addEventListener('touchmove', this._onMove, { passive: false });
            window.addEventListener('touchend', this._onUp);
            window.addEventListener('touchcancel', this._onUp);
        },
        init() {
            this._onMove = (e) => this.onMove(e);
            this._onUp = () => this.onUp();
            this.bindReset();
            this.$nextTick(() => this.measure());
            window.addEventListener('resize', () => this.measure(), { passive: true });
        },
        onMove(e) {
            if (!this.dragging) return;
            if (e.cancelable) e.preventDefault();
            const x = (e.touches?.[0] || e).clientX;
            const dx = x - this._startX;
            const delta = this._rtl ? -dx : dx;
            this.progress = Math.min(1, Math.max(0, this._startProg + delta / Math.max(this._max, 1)));
        },
        onUp() {
            if (!this.dragging) return;
            this.dragging = false;
            window.removeEventListener('pointermove', this._onMove);
            window.removeEventListener('pointerup', this._onUp);
            window.removeEventListener('pointercancel', this._onUp);
            window.removeEventListener('touchmove', this._onMove);
            window.removeEventListener('touchend', this._onUp);
            window.removeEventListener('touchcancel', this._onUp);
            if (this.progress >= this.threshold) {
                this.progress = 1;
                this.locked = true;
                if (navigator.vibrate) navigator.vibrate(14);
                this.$dispatch('swipe-confirm');
            } else {
                this.progress = 0;
            }
        },
        reset() {
            this.progress = 0;
            this.dragging = false;
            this.locked = false;
        },
        armLoading() {
            this.progress = 1;
            this.locked = true;
        },
        bindReset() {
            this._onReset = () => this.reset();
            window.addEventListener('sanad:swipe-reset', this._onReset);
        },
        destroy() {
            if (this._onReset) window.removeEventListener('sanad:swipe-reset', this._onReset);
        },
    }));

    // ------------------------------------------------------------ «خلّينا نكلمك»: consultation / call / follow-up
    Alpine.data('callback', (types, wa) => ({
        types, wa,
        form: { type: 'consultation', name: '', phone: '', when: 'now', order_code: '', message: '', website: '' },
        errors: {}, sending: false, done: null,
        WHEN: { now: 'أقرب وقت', afternoon: 'بعد الضهر', evening: 'بالليل', tomorrow: 'بكرة الصبح' },
        TYPE: { consultation: 'استشارة', call: 'مكالمة', follow_up: 'متابعة طلب' },
        init() {
            const saved = JSON.parse(localStorage.getItem('sanad_customer') || '{}');
            this.form.name = saved.name || '';
            this.form.phone = saved.phone || '';
            // deep link from the order page: /contact?type=follow_up&order=SND-XXXXXX#callback
            const p = new URLSearchParams(location.search);
            if (this.types.includes(p.get('type'))) this.form.type = p.get('type');
            if (p.get('order')) { this.form.order_code = p.get('order').toUpperCase(); this.form.type = 'follow_up'; }
        },
        get cta() {
            return { consultation: 'احجز الاستشارة', call: 'اطلب المكالمة', follow_up: 'تابع طلبي' }[this.form.type];
        },
        whenLabel(w) { return this.WHEN[w] ?? ''; },
        waFallback(d = null) {
            const f = d ?? this.form;
            const text = `أهلًا سند، عايز ${this.TYPE[f.type]}${f.name ? ' · ' + f.name : ''}${f.phone ? ' · ' + f.phone : ''}`;
            return `https://wa.me/${this.wa}?text=${encodeURIComponent(text)}`;
        },
        async submit() {
            this.sending = true; this.errors = {};
            const payload = { ...this.form, order_code: this.form.type === 'follow_up' ? this.form.order_code : '' };
            try {
                await axios.post('/sales-requests', payload);
                localStorage.setItem('sanad_customer', JSON.stringify({ name: this.form.name, phone: this.form.phone }));
                this.done = { ...this.form };
                fbq('track', 'Lead', { content_name: this.TYPE[this.form.type] });
                if (navigator.vibrate) navigator.vibrate(12);
            } catch (e) {
                if (e.response?.status === 422) this.errors = e.response.data.errors || {};
                else if (e.response?.status === 429) Alpine.store('toast').show('طلبات كتير ورا بعض، استنى دقيقة وجرّب تاني', { error: true });
                else Alpine.store('toast').show('حصلت مشكلة، جرّب تاني أو ابعت واتساب', { error: true });
            } finally {
                this.sending = false;
            }
        },
        reset() { this.done = null; this.errors = {}; },
    }));

    // ------------------------------------------------------------ heritage counter (hero + about)
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const arDigits = (n) => String(n).replace(/\d/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);
    const animateCount = (ctx, to, ms = 1400) => {
        if (ctx._done) return;
        ctx._done = true;
        if (reduceMotion) { ctx.n = arDigits(to); return; }
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / ms);
            const eased = 1 - Math.pow(1 - t, 3);
            ctx.n = arDigits(Math.round(to * eased));
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    Alpine.data('heritageCount', (to = 50) => ({
        n: reduceMotion ? arDigits(to) : '٠',
        _done: false,
        init() {
            const io = new IntersectionObserver(([e]) => {
                if (!e?.isIntersecting) return;
                animateCount(this, to);
                io.disconnect();
            }, { threshold: 0.35 });
            io.observe(this.$el);
        },
    }));

    Alpine.data('aboutStory', (to = 50) => ({
        shown: false,
        n: reduceMotion ? arDigits(to) : '٠',
        _done: false,
        init() {
            const io = new IntersectionObserver(([e]) => {
                if (!e?.isIntersecting) return;
                this.shown = true;
                animateCount(this, to, 1600);
                io.disconnect();
            }, { threshold: 0.25, rootMargin: '0px 0px -8% 0px' });
            io.observe(this.$el);
        },
    }));

    // ------------------------------------------------------------ product page
    Alpine.data('product', (variants, media) => ({
        variants: variants || [], media: media || [], vi: 0, qty: 1, m: 0,
        get v() { return this.variants[this.vi] || null; },
        get cur() { return this.media[this.m] || {}; },
        inc() { this.qty = Math.min(20, this.qty + 1); },
        dec() { this.qty = Math.max(1, this.qty - 1); },
        swipe(dir) { this.m = (this.m + dir + this.media.length) % this.media.length; },
        async share(title, url) {
            if (navigator.share) {
                try { await navigator.share({ title, text: title, url }); } catch (_) { /* user cancelled */ }
            } else {
                try { await navigator.clipboard.writeText(url); Alpine.store('toast').show('اتنسخ رابط المنتج'); } catch (_) { /* clipboard blocked */ }
            }
        },
    }));

    // ------------------------------------------------------------ cart page (live qty)
    Alpine.data('cartPage', (lines) => ({
        lines, saving: null,
        get subtotal() { return this.lines.reduce((a, l) => a + l.price * l.qty, 0); },
        async set(l, qty) {
            this.saving = l.id;
            const { data } = await axios.post('/cart/update', { variant_id: l.id, qty });
            this.lines = data.cart.lines; Alpine.store('cart').count = data.cart.count; this.saving = null;
        },
    }));

    // ------------------------------------------------------------ checkout (live shipping + swipe confirm)
    Alpine.data('checkout', (subtotal) => ({
        subtotal, shipping: null, eta: null, sending: false,
        name: '', phone: '', governorateId: '', address: '',
        swipeProgress: 0, swipeDragging: false, swipeThreshold: 0.9,
        _swipeMax: 0, _swipeRtl: true, _swipeStartX: 0, _swipeStartProg: 0,
        init() {
            this.name = this.$refs.checkoutForm?.querySelector('#name')?.value || '';
            this.phone = this.$refs.checkoutForm?.querySelector('#phone')?.value || '';
            this.governorateId = this.$refs.gov?.value || '';
            this.address = this.$refs.checkoutForm?.querySelector('#address')?.value || '';
            this._onSwipeMove = (e) => this.swipeMove(e);
            this._onSwipeUp = () => this.swipeUp();
            this.$nextTick(() => this.measureSwipe());
            window.addEventListener('resize', () => this.measureSwipe(), { passive: true });
        },
        get canSwipe() {
            return !!(this.name?.trim() && this.phone?.trim() && this.governorateId && this.address?.trim());
        },
        get swipeKnobStyle() {
            const travel = Math.max(0, this._swipeMax) * this.swipeProgress;
            return this._swipeRtl
                ? `transform: translateX(${-travel}px)`
                : `transform: translateX(${travel}px)`;
        },
        measureSwipe() {
            const track = this.$refs.swipeTrack;
            const knob = this.$refs.swipeKnob;
            if (!track || !knob) return;
            this._swipeRtl = getComputedStyle(track).direction === 'rtl';
            this._swipeMax = Math.max(0, track.clientWidth - knob.offsetWidth - 8);
        },
        swipeDown(e) {
            if (!this.canSwipe || this.sending || this.swipeDragging) return;
            e.preventDefault();
            this.measureSwipe();
            this.swipeDragging = true;
            this._swipeStartX = (e.touches?.[0] || e).clientX;
            this._swipeStartProg = this.swipeProgress;
            window.addEventListener('pointermove', this._onSwipeMove);
            window.addEventListener('pointerup', this._onSwipeUp);
            window.addEventListener('pointercancel', this._onSwipeUp);
            window.addEventListener('touchmove', this._onSwipeMove, { passive: false });
            window.addEventListener('touchend', this._onSwipeUp);
            window.addEventListener('touchcancel', this._onSwipeUp);
        },
        swipeMove(e) {
            if (!this.swipeDragging) return;
            if (e.cancelable) e.preventDefault();
            const x = (e.touches?.[0] || e).clientX;
            const dx = x - this._swipeStartX;
            const delta = this._swipeRtl ? -dx : dx;
            this.swipeProgress = Math.min(1, Math.max(0, this._swipeStartProg + delta / Math.max(this._swipeMax, 1)));
        },
        swipeUp() {
            if (!this.swipeDragging) return;
            this.swipeDragging = false;
            window.removeEventListener('pointermove', this._onSwipeMove);
            window.removeEventListener('pointerup', this._onSwipeUp);
            window.removeEventListener('pointercancel', this._onSwipeUp);
            window.removeEventListener('touchmove', this._onSwipeMove);
            window.removeEventListener('touchend', this._onSwipeUp);
            window.removeEventListener('touchcancel', this._onSwipeUp);
            if (this.swipeProgress >= this.swipeThreshold) {
                this.swipeProgress = 1;
                if (navigator.vibrate) navigator.vibrate(14);
                this.confirmSwipe();
            } else {
                this.swipeProgress = 0;
            }
        },
        async quote(id) {
            if (!id) { this.shipping = null; this.eta = null; return; }
            const { data } = await axios.get('/shipping', { params: { governorate_id: id } });
            this.shipping = data.shipping; this.eta = data.delivery_time;
        },
        get total() { return this.subtotal + (this.shipping || 0); },
        confirmSwipe() {
            if (this.sending || !this.canSwipe) return;
            this.swipeProgress = 1;
            const form = this.$refs.checkoutForm;
            if (!form) return;
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        },
    }));

    // ------------------------------------------------------------ AI herb quiz (gamified)
    Alpine.data('herbQuiz', (questions = [], opts = {}) => ({
        questions,
        resultUrl: opts.resultUrl || '/quiz',
        step: 0,
        answers: {},
        values: {},
        done: false,
        loading: false,
        error: null,
        result: null,
        justPicked: false,
        xp: 0,
        iconFor(key, value = null) {
            const byValue = {
                male: 'user', female: 'flower', unspecified: 'users',
                erection: 'flame', libido: 'heart', stamina: 'bolt', energy: 'bolt',
                focus: 'target', calm: 'moon', women_vitality: 'leaf',
                none: 'check', sometimes: 'clock', often: 'flame', prefer_not: 'shield',
                rare: 'moon', weekly: 'clock', few_weekly: 'bolt', high: 'flame',
                soft_energy: 'bolt', mood: 'moon', immunity: 'shield',
                pressure: 'pill', ed_pills: 'pill', other: 'box',
                roots: 'root', powder: 'spoon', tea: 'cup', bundle: 'box',
                morning: 'bolt', evening_sex: 'flame', daily: 'clock', bedtime: 'moon',
                under_25: 'spark', '25_35': 'bolt', '35_45': 'target', '45_55': 'shield', over_55: 'leaf',
            };
            const byKey = {
                gender: 'users', age: 'clock', goal: 'target', erection: 'flame',
                activity: 'heart', women_focus: 'flower', medication: 'pill',
                form: 'leaf', timing: 'clock',
            };
            return byValue[value] || byKey[key] || 'star';
        },
        isVisible(q) {
            const rule = q.show_if;
            if (!rule || typeof rule !== 'object') return true;
            return Object.entries(rule).every(([key, allowed]) => {
                const v = this.values[key];
                return Array.isArray(allowed) ? allowed.includes(v) : allowed === v;
            });
        },
        get visible() { return this.questions.filter((q) => this.isVisible(q)); },
        get current() { return this.visible[this.step] || { question: '', options: [], key: '' }; },
        get visibleOptions() {
            const gender = this.values.gender;
            return (this.current.options || [])
                .map((opt, i) => ({ ...opt, _i: i, icon: this.iconFor(this.current.key, opt.value) }))
                .filter((opt) => !opt.for_gender || !gender || gender === 'unspecified' || opt.for_gender === gender);
        },
        get progress() {
            if (!this.visible.length) return 0;
            return Math.round(((this.step + (this.done ? 1 : 0)) / this.visible.length) * 100);
        },
        get levelLabel() {
            if (this.progress >= 80) return 'قريب من الترشيح';
            if (this.progress >= 50) return 'منتصف الرحلة';
            if (this.progress >= 20) return 'بدأنا كويس';
            return 'أول خطوة';
        },
        pick(i) {
            const q = this.current;
            if (!q?.id && q?.id !== 0) return;
            this.answers[q.id] = i;
            const opt = q.options?.[i];
            if (q.key) this.values[q.key] = opt?.value ?? opt?.label ?? null;
            this.xp += 10;
            this.justPicked = true;
            this.pruneHiddenAnswers();
            if (navigator.vibrate) navigator.vibrate(10);
            setTimeout(() => {
                this.justPicked = false;
                if (this.step < this.visible.length - 1) this.step++;
                else this.submit();
            }, 180);
        },
        pruneHiddenAnswers() {
            const visibleIds = new Set(this.questions.filter((q) => this.isVisible(q)).map((q) => q.id));
            Object.keys(this.answers).forEach((id) => {
                if (!visibleIds.has(Number(id))) {
                    delete this.answers[id];
                    const q = this.questions.find((x) => x.id === Number(id));
                    if (q?.key) delete this.values[q.key];
                }
            });
        },
        back() { if (this.step > 0) this.step--; },
        restart() {
            this.step = 0; this.answers = {}; this.values = {};
            this.done = false; this.result = null; this.error = null; this.xp = 0;
        },
        async submit() {
            this.done = true; this.loading = true; this.error = null;
            try {
                const { data } = await axios.post(this.resultUrl, { answers: this.answers });
                this.result = data;
                this.xp += 40;
            } catch (e) {
                this.error = e.response?.data?.message || 'حصلت مشكلة، جرّب تاني';
            } finally { this.loading = false; }
        },
    }));

  // ------------------------------------------------------------ smart storefront (30 features UI)
    const smartSessionKey = () => {
        const k = 'sanad_smart_session_key';
        let id = localStorage.getItem(k);
        if (!id) {
            id = (crypto.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`).replace(/-/g, '').slice(0, 32);
            localStorage.setItem(k, id);
        }
        return id;
    };

    Alpine.data('smartConcierge', (productId = null) => ({
        open: false,
        draft: '',
        messages: [],
        history: [],
        loading: false,
        productId,
        scroll() {
            this.$nextTick(() => {
                const el = this.$refs.scroll;
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
        toggle() {
            this.open = !this.open;
            if (this.open) this.scroll();
        },
        async send() {
            const text = this.draft.trim();
            if (!text || this.loading) return;
            this.messages.push({ role: 'user', content: text });
            this.history.push({ role: 'user', content: text });
            this.draft = '';
            this.loading = true;
            this.scroll();
            try {
                const payload = {
                    message: text,
                    session_id: smartSessionKey(),
                    history: this.history.slice(-8),
                };
                if (this.productId) payload.product_id = this.productId;
                const { data } = await axios.post('/smart/concierge', payload);
                const reply = data.reply || 'تمام.';
                this.messages.push({ role: 'assistant', content: reply });
                this.history.push({ role: 'assistant', content: reply });
                if (data.session_id) localStorage.setItem('sanad_smart_session_key', data.session_id);
                (data.product_slugs || []).forEach((slug) => {
                    this.messages.push({ role: 'assistant', content: `منتج مقترح: ${slug} — /p/${slug}` });
                });
            } catch (_) {
                Alpine.store('toast').show('مش قدرين نوصل للكونسيرج دلوقتي، جرّب تاني', { error: true });
            } finally {
                this.loading = false;
                this.scroll();
            }
        },
    }));

    Alpine.data('smartRail', () => ({
        items: [],
        loading: true,
        async load() {
            try {
                const { data } = await axios.get('/smart/personalize');
                this.items = data.items || [];
            } catch (_) {
                this.items = [];
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('smartEmptyGuide', (opts = {}) => ({
        kind: opts.kind || 'default',
        title: opts.title || '',
        body: opts.body || '',
        ctaLabel: opts.cta || '',
        ctaHref: opts.href || null,
        async load() {
            if (this.title && this.body) {
                if (!this.ctaHref) {
                    const links = { cart: '/quiz', search: '/shop', default: '/shop' };
                    this.ctaHref = links[this.kind] || '/shop';
                }
                if (!this.ctaLabel) {
                    this.ctaLabel = { cart: 'ابدأ الكويز', search: 'شوف كل المنتجات', default: 'المتجر' }[this.kind] || 'المتجر';
                }
                return;
            }
            try {
                const { data } = await axios.post('/smart/empty-state', { kind: this.kind });
                this.title = data.title; this.body = data.body; this.ctaLabel = data.cta;
                this.ctaHref = this.kind === 'cart' ? '/quiz' : '/shop';
            } catch (_) { /* keep defaults */ }
        },
    }));

    Alpine.data('smartGoalsPage', () => ({
        paths: [],
        loading: true,
        async load() {
            try {
                const { data } = await axios.get('/smart/goal-paths');
                this.paths = data.paths || [];
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('smartStackPage', () => ({
        goal: 'energy',
        slugs: [],
        note: '',
        loading: false,
        async load() { await this.fetchStack(); },
        async fetchStack() {
            this.loading = true;
            try {
                const { data } = await axios.post('/smart/stack-builder', { goal: this.goal });
                this.slugs = data.product_slugs || [];
                this.note = data.note || '';
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('smartSymptomPage', () => ({
        text: '',
        disclaimer: '',
        slugs: [],
        loading: false,
        async submit() {
            if (!this.text.trim()) return;
            this.loading = true;
            try {
                const { data } = await axios.post('/smart/symptom-match', { text: this.text.trim() });
                this.disclaimer = data.disclaimer || '';
                this.slugs = data.product_slugs || [];
            } catch (_) {
                Alpine.store('toast').show('حصلت مشكلة، جرّب تاني', { error: true });
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data('brewGuide', (cfg = {}) => ({
        scene: cfg.scene || 'root',
        accent: cfg.accent || '#B8863A',
        label: cfg.label || '',
        steps: cfg.steps || [],
        strongSteps: cfg.strongSteps || [],
        captionBase: cfg.caption || '',
        captionStrong: cfg.strongCaption || '',
        syncId: cfg.syncId || null,
        step: 0,
        strong: false,
        playing: false,
        reduceMotion: false,
        timer: null,
        get activeSteps() {
            return this.strong ? (this.strongSteps.length ? this.strongSteps : this.steps) : this.steps;
        },
        get caption() {
            return this.strong ? (this.captionStrong || this.captionBase) : this.captionBase;
        },
        init() {
            try {
                this.reduceMotion = !!Alpine.store('experience')?.reduceMotion
                    || matchMedia('(prefers-reduced-motion: reduce)').matches;
            } catch (_) {
                this.reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
            }
            if (!this.reduceMotion && this.scene !== 'none') {
                this.play();
            }
            window.addEventListener('sanad:brew-step', (e) => {
                if (this.syncId && e.detail?.syncId && e.detail.syncId !== this.syncId) return;
                if (typeof e.detail?.step === 'number') {
                    this.pause();
                    this.step = Math.max(0, Math.min(e.detail.step, this.activeSteps.length - 1));
                }
                if (typeof e.detail?.strong === 'boolean') {
                    this.strong = e.detail.strong;
                }
            });
        },
        setStrong(on) {
            this.strong = !!on;
            this.reset();
            if (!this.reduceMotion) this.play();
            window.dispatchEvent(new CustomEvent('sanad:brew-mode', {
                detail: { syncId: this.syncId, strong: this.strong },
            }));
        },
        play() {
            if (this.scene === 'none' || !this.activeSteps.length) return;
            this.playing = true;
            clearInterval(this.timer);
            const dwell = this.reduceMotion ? 0 : 2200;
            if (!dwell) {
                this.step = this.activeSteps.length - 1;
                this.playing = false;
                return;
            }
            this.timer = setInterval(() => {
                if (this.step >= this.activeSteps.length - 1) {
                    this.pause();
                    return;
                }
                this.step += 1;
                window.dispatchEvent(new CustomEvent('sanad:brew-guide-step', {
                    detail: { syncId: this.syncId, step: this.step, strong: this.strong },
                }));
            }, dwell);
        },
        pause() {
            this.playing = false;
            clearInterval(this.timer);
        },
        reset() {
            this.pause();
            this.step = 0;
        },
        destroy() {
            clearInterval(this.timer);
        },
    }));

    Alpine.data('smartProductTools', (cfg) => ({
        cfg,
        tab: 'qa',
        tabs: (cfg?.topicalOnly
            ? [
                { key: 'qa', label: 'سؤال فوري' },
                { key: 'caution', label: 'احتياط' },
                { key: 'reviews', label: 'ملخص تقييم' },
                { key: 'auth', label: 'مصدر' },
                { key: 'wa', label: 'واتساب' },
                { key: 'savings', label: 'توفير' },
            ]
            : [
                { key: 'qa', label: 'سؤال فوري' },
                { key: 'cost', label: 'تكلفة يوم' },
                { key: 'dose', label: 'جرعة' },
                { key: 'brew', label: 'مؤقت غلي' },
                { key: 'pack', label: 'عبوة' },
                { key: 'caution', label: 'احتياط' },
                { key: 'reviews', label: 'ملخص تقييم' },
                { key: 'auth', label: 'مصدر' },
                { key: 'wa', label: 'واتساب' },
                { key: 'routine', label: 'روتين' },
                { key: 'reorder', label: 'إعادة طلب' },
                { key: 'savings', label: 'توفير' },
                { key: 'prefs', label: 'تفضيلات' },
            ]),
        qaQ: '', qaA: '', qaLoading: false,
        cost: null, costLoading: false,
        doseWeight: 70, doseGoal: '', doseAdvice: '', doseNote: '', doseLoading: false,
        brewSteps: [], brewStrongSteps: [], brewTotal: 0, brewStrongTotal: 0,
        brewStrong: false, brewScene: null, brewCaption: '', brewLeft: null,
        brewRunning: false, brewTimer: null, brewStepIndex: 0,
        packDays: 30, packPick: null, packLoading: false,
        cautionMed: '', cautionFlags: [], cautionLoading: false,
        reviewSummary: '', reviewLoading: false,
        authLines: [],
        waIntent: 'help', waText: '', waHref: '',
        routine: null, routineLoading: false,
        reorder: null,
        savingsHint: '',
        prefGoal: '', prefForm: '', prefTiming: '', prefSaved: false,
        get brewFmt() {
            const s = this.brewLeft ?? this.brewActiveTotal * 60;
            const m = Math.floor(s / 60);
            const r = s % 60;
            return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
        },
        async init() {
            try {
                await axios.post(this.cfg.urls.recent, { product_id: this.cfg.id });
            } catch (_) { /* optional */ }
            this.fetchCost();
            this.loadAuth();
            this.fetchReviews();
            window.addEventListener('sanad:brew-mode', (e) => {
                if (e.detail?.syncId && e.detail.syncId !== this.cfg.slug) return;
                if (typeof e.detail?.strong === 'boolean' && e.detail.strong !== this.brewStrong) {
                    this.brewStrong = e.detail.strong;
                    if (this.brewSteps.length) {
                        this.brewPause();
                        this.brewLeft = this.brewActiveTotal * 60;
                        this.brewStepIndex = 0;
                    }
                }
            });
        },
        async ask() {
            if (!this.qaQ.trim()) return;
            this.qaLoading = true;
            try {
                const { data } = await axios.post(this.cfg.urls.qa, { question: this.qaQ.trim() });
                this.qaA = data.answer || data.reply || '';
            } catch (_) {
                this.qaA = 'مش قدرين نجاوب دلوقتي — كلمنا واتساب.';
            } finally {
                this.qaLoading = false;
            }
        },
        async fetchCost() {
            this.costLoading = true;
            try {
                const { data } = await axios.get(this.cfg.urls.cost);
                this.cost = data;
            } finally {
                this.costLoading = false;
            }
        },
        async fetchDose() {
            this.doseLoading = true;
            try {
                const { data } = await axios.post(this.cfg.urls.dose, {
                    weight_kg: this.doseWeight || null,
                    goal: this.doseGoal || null,
                });
                this.doseAdvice = data.suggest_grams != null ? `جرعة مقترحة: ${data.suggest_grams} جرام` : '';
                this.doseNote = data.note || '';
            } finally {
                this.doseLoading = false;
            }
        },
        get brewActiveSteps() {
            return this.brewStrong && this.brewStrongSteps.length ? this.brewStrongSteps : this.brewSteps;
        },
        get brewActiveTotal() {
            return this.brewStrong ? (this.brewStrongTotal || this.brewTotal) : this.brewTotal;
        },
        async loadBrew() {
            const { data } = await axios.get(this.cfg.urls.brew);
            this.brewSteps = data.steps || [];
            this.brewStrongSteps = data.strong_steps || [];
            this.brewTotal = data.total_minutes || 0;
            this.brewStrongTotal = data.strong_total_minutes || this.brewTotal;
            this.brewScene = data.scene || null;
            this.brewCaption = this.brewStrong ? (data.strong_caption || data.caption || '') : (data.caption || '');
            this.brewLeft = this.brewActiveTotal * 60;
            this.brewStepIndex = 0;
            this.emitBrewStep();
        },
        setBrewStrong(on) {
            this.brewStrong = !!on;
            if (!this.brewSteps.length) return;
            this.brewPause();
            this.brewLeft = this.brewActiveTotal * 60;
            this.brewStepIndex = 0;
            this.brewCaption = '';
            this.emitBrewStep();
            window.dispatchEvent(new CustomEvent('sanad:brew-step', {
                detail: { syncId: this.cfg.slug, step: 0, strong: this.brewStrong },
            }));
        },
        emitBrewStep() {
            window.dispatchEvent(new CustomEvent('sanad:brew-step', {
                detail: { syncId: this.cfg.slug, step: this.brewStepIndex, strong: this.brewStrong },
            }));
        },
        brewStart() {
            if (!this.brewActiveTotal) return;
            if (this.brewLeft == null) this.brewLeft = this.brewActiveTotal * 60;
            this.brewRunning = true;
            clearInterval(this.brewTimer);
            this.brewTimer = setInterval(() => {
                if (this.brewLeft <= 0) {
                    this.brewPause();
                    this.brewStepIndex = Math.max(0, this.brewActiveSteps.length - 1);
                    this.emitBrewStep();
                    Alpine.store('toast').show('خلص وقت التحضير');
                    return;
                }
                this.brewLeft -= 1;
                const elapsed = (this.brewActiveTotal * 60) - this.brewLeft;
                let cursor = 0;
                let acc = 0;
                for (let i = 0; i < this.brewActiveSteps.length; i += 1) {
                    acc += (this.brewActiveSteps[i].minutes || 0) * 60;
                    if (elapsed >= acc) cursor = Math.min(i + 1, this.brewActiveSteps.length - 1);
                }
                if (cursor !== this.brewStepIndex) {
                    this.brewStepIndex = cursor;
                    this.emitBrewStep();
                }
            }, 1000);
        },
        brewPause() {
            this.brewRunning = false;
            clearInterval(this.brewTimer);
        },
        brewReset() {
            this.brewPause();
            this.brewLeft = this.brewActiveTotal * 60;
            this.brewStepIndex = 0;
            this.emitBrewStep();
        },
        async fetchPack() {
            this.packLoading = true;
            try {
                const { data } = await axios.post(this.cfg.urls.pack, { target_days: this.packDays });
                this.packPick = data;
            } finally {
                this.packLoading = false;
            }
        },
        async fetchCaution() {
            this.cautionLoading = true;
            try {
                const { data } = await axios.post(this.cfg.urls.caution, { medication: this.cautionMed || null });
                this.cautionFlags = data.flags || [];
            } finally {
                this.cautionLoading = false;
            }
        },
        async fetchReviews() {
            this.reviewLoading = true;
            try {
                const { data } = await axios.get(this.cfg.urls.reviews);
                this.reviewSummary = data.summary || '';
            } finally {
                this.reviewLoading = false;
            }
        },
        async loadAuth() {
            const { data } = await axios.get(this.cfg.urls.auth);
            this.authLines = data.lines || [];
        },
        async composeWa() {
            const intent = this.waIntent === 'help' ? 'help' : this.waIntent;
            const { data } = await axios.post(this.cfg.urls.wa, {
                intent,
                context: { product: this.cfg.name, items: this.cfg.name, goal: this.doseGoal || 'طاقة' },
            });
            this.waText = data.text || '';
            const phone = this.cfg.urls.waPhone || '';
            this.waHref = phone ? `https://wa.me/${phone}?text=${encodeURIComponent(this.waText)}` : '#';
        },
        async fetchRoutine() {
            this.routineLoading = true;
            try {
                const { data } = await axios.post(this.cfg.urls.routine, { product_ids: [this.cfg.id] });
                this.routine = data;
            } finally {
                this.routineLoading = false;
            }
        },
        async fetchReorder() {
            const { data } = await axios.get(this.cfg.urls.reorder);
            this.reorder = data;
        },
        async fetchSavings() {
            const { data } = await axios.get(this.cfg.urls.savings);
            this.savingsHint = data.hint || data.note || 'مفيش نصيحة إضافية دلوقتي.';
        },
        async savePrefs() {
            await axios.post(this.cfg.urls.preferences, {
                goal: this.prefGoal || null,
                form: this.prefForm || null,
                timing: this.prefTiming || null,
            });
            this.prefSaved = true;
            Alpine.store('toast').show('اتحفظ تفضيلك');
        },
    }));

    // extend global search store (defined in app-shell.js)
    const search = Alpine.store('search');
    Object.assign(search, {
        query: '',
        smartResults: [],
        smartIntent: null,
        smartLoading: false,
        listening: false,
        voiceSupported: typeof window !== 'undefined' && !!(window.SpeechRecognition || window.webkitSpeechRecognition),
        _searchDebounce: null,
        _recognition: null,
        onQueryInput(q) {
            this.query = q;
            clearTimeout(this._searchDebounce);
            if (!q || q.trim().length < 2) {
                this.smartResults = [];
                this.smartIntent = null;
                return;
            }
            this._searchDebounce = setTimeout(() => this.fetchSmart(q.trim()), 280);
        },
        async fetchSmart(q, voice = false) {
            this.smartLoading = true;
            try {
                const { data } = await axios.post('/smart/search', { q, voice });
                this.smartResults = data.results || [];
                this.smartIntent = data.intent || null;
            } catch (_) {
                this.smartResults = [];
            } finally {
                this.smartLoading = false;
            }
        },
        toggleVoice(inputId = 'q-mobile') {
            if (!this.voiceSupported) {
                Alpine.store('toast').show('المتصفح مش بيدعم الصوت هنا', { error: true });
                return;
            }
            if (this.listening) {
                this._recognition?.stop?.();
                return;
            }
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            const rec = new SR();
            rec.lang = 'ar-EG';
            rec.interimResults = false;
            rec.maxAlternatives = 1;
            rec.onresult = (e) => {
                const text = e.results?.[0]?.[0]?.transcript || '';
                const input = document.getElementById(inputId);
                if (input) {
                    input.value = text;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
                this.onQueryInput(text);
                this.fetchSmart(text, true);
            };
            rec.onend = () => { this.listening = false; };
            rec.onerror = () => {
                this.listening = false;
                Alpine.store('toast').show('مش سامعين كويس، جرّب تكتب', { error: true });
            };
            this._recognition = rec;
            this.listening = true;
            rec.start();
        },
    });
});

window.Alpine = Alpine;
Alpine.start();
