import axios from 'axios';
import Alpine from 'alpinejs';
import './app-shell';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content;

const fbq = (...args) => window.fbq && window.fbq(...args);

// Must be defined before Alpine.start(): x-text expressions call it during init.
window.money = window.egp = (n) => (n == null || Number.isNaN(n) ? 'اسأل عن السعر' : Number(n).toLocaleString('en-US') + ' ج');

document.addEventListener('alpine:init', () => {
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
    });

    // ------------------------------------------------------------ quick order bottom sheet
    Alpine.store('quick', {
        open: false, item: null, qty: 1, sending: false, errors: {}, quote: null,
        form: { name: '', phone: '', governorate_id: '', address: '', website: '' },
        show(item) {
            this.item = item; this.qty = 1; this.errors = {}; this.quote = null; this.open = true;
            this._scrollY = window.scrollY;
            const saved = JSON.parse(localStorage.getItem('sanad_customer') || '{}');
            Object.assign(this.form, saved);
            document.documentElement.classList.add('overflow-hidden');
            fbq('track', 'InitiateCheckout', { content_ids: [String(item.id)], value: item.price, currency: 'EGP' });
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
        close() {
            this.open = false;
            document.documentElement.classList.remove('overflow-hidden');
            if (typeof this._scrollY === 'number') window.scrollTo({ top: this._scrollY, left: 0, behavior: 'auto' });
        },
        async requote() {
            if (!this.form.governorate_id || !this.item) return;
            const { data } = await axios.get('/shipping', { params: { governorate_id: this.form.governorate_id, variant_id: this.item.id, qty: this.qty } });
            this.quote = data;
        },
        async submit() {
            this.sending = true; this.errors = {};
            try {
                const { data } = await axios.post('/quick-order', { ...this.form, variant_id: this.item.id, qty: this.qty });
                const { website, ...keep } = this.form;
                localStorage.setItem('sanad_customer', JSON.stringify(keep));
                window.location = data.redirect;
            } catch (e) {
                if (e.response?.status === 422) this.errors = e.response.data.errors || {};
                else if (e.response?.status === 429) Alpine.store('toast').show('طلبات كتير ورا بعض، استنى دقيقة وجرّب تاني', { error: true });
                else Alpine.store('toast').show('حصلت مشكلة في الاتصال، جرّب تاني أو اطلب واتساب', { error: true });
                this.sending = false;
            }
        },
    });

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

    // ------------------------------------------------------------ checkout (live shipping)
    Alpine.data('checkout', (subtotal) => ({
        subtotal, shipping: null, eta: null, sending: false,
        async quote(id) {
            if (!id) return;
            const { data } = await axios.get('/shipping', { params: { governorate_id: id } });
            this.shipping = data.shipping; this.eta = data.delivery_time;
        },
        get total() { return this.subtotal + (this.shipping || 0); },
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
});

window.Alpine = Alpine;
Alpine.start();
