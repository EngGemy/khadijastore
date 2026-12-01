import axios from 'axios';
import Alpine from 'alpinejs';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content;

const fbq = (...args) => window.fbq && window.fbq(...args);

document.addEventListener('alpine:init', () => {
    // ------------------------------------------------------------ cart + toast (global)
    Alpine.store('cart', {
        count: Number(document.body.dataset.cart || 0),
        busy: null,
        async add(variantId, qty = 1) {
            this.busy = variantId;
            try {
                const { data } = await axios.post('/cart/add', { variant_id: variantId, qty });
                this.count = data.cart.count;
                Alpine.store('toast').show(data.message, { action: 'السلة', href: '/cart' });
                if (navigator.vibrate) navigator.vibrate(12);
                fbq('track', 'AddToCart', data.pixel);
            } catch (e) {
                Alpine.store('toast').show(e.response?.data?.message || 'حصلت مشكلة، جرّب تاني', { error: true });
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

    // ------------------------------------------------------------ quick order bottom sheet
    Alpine.store('quick', {
        open: false, item: null, qty: 1, sending: false, errors: {}, quote: null,
        form: { name: '', phone: '', governorate_id: '', address: '', website: '' },
        show(item) {
            this.item = item; this.qty = 1; this.errors = {}; this.quote = null; this.open = true;
            const saved = JSON.parse(localStorage.getItem('sanad_customer') || '{}');
            Object.assign(this.form, saved);
            document.documentElement.classList.add('overflow-hidden');
            fbq('track', 'InitiateCheckout', { content_ids: [String(item.id)], value: item.price, currency: 'EGP' });
            if (this.form.governorate_id) this.requote();
        },
        close() { this.open = false; document.documentElement.classList.remove('overflow-hidden'); },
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

    // ------------------------------------------------------------ product page
    Alpine.data('product', (variants, media) => ({
        variants, media, vi: 0, qty: 1, m: 0,
        get v() { return this.variants[this.vi]; },
        get cur() { return this.media[this.m]; },
        inc() { this.qty = Math.min(20, this.qty + 1); },
        dec() { this.qty = Math.max(1, this.qty - 1); },
        swipe(dir) { this.m = (this.m + dir + this.media.length) % this.media.length; },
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
});

window.Alpine = Alpine;
Alpine.start();

window.egp = (n) => (n == null ? 'اسأل عن السعر' : Number(n).toLocaleString('en-US') + ' ج');
