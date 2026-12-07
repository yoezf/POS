// Kasir screen. The cart lives here; the server re-prices everything when paying, so the
// numbers shown are only a preview. A payment that cannot reach the server is kept in an
// offline queue on this device and sent again with the same client_uuid (saved once).

import { startScanner, scanError } from './scanner';
import sendIntent, { scanNative } from './btprint';

const rupiah = new Intl.NumberFormat('id-ID');

// A short beep (and a buzz where the device has one) so the cashier knows a scan was taken, without looking.
let beepContext = null;
function beep(ok) {
    try { navigator.vibrate && navigator.vibrate(ok ? 60 : [80, 60, 80]); } catch (e) { /* no vibration */ }
    try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        beepContext = beepContext || new Ctx();
        const o = beepContext.createOscillator(), g = beepContext.createGain();
        o.frequency.value = ok ? 880 : 220; g.gain.value = 0.08;
        o.connect(g); g.connect(beepContext.destination);
        o.start(); o.stop(beepContext.currentTime + (ok ? 0.08 : 0.25));
    } catch (e) { /* no sound */ }
}

// crypto.randomUUID exists only on https or localhost; a laptop server reached over WiFi (http://192.168.x.x) has neither.
const uuid = () => crypto.randomUUID ? crypto.randomUUID()
    : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));

export default function pos(boot) {
    const queueKey = 'pos_queue_' + boot.outlet.id;
    const catalogKey = 'pos_catalog_' + boot.outlet.id;
    const cartKey = 'pos_cart_' + boot.outlet.id;
    let lineKey = 1;

    return {
        boot,
        outletId: boot.outlet.id,
        shift: boot.shift,
        catalog: boot.catalog,
        payMethods: boot.payments,
        category: null,
        search: '',
        cart: [],
        disc: null,            // applied discount: { kind: 'promo'|'percent'|'amount', promo?, value, reason, pin }
        discountSheet: null,   // the open discount dialog
        takeaway: false,       // bungkus: a label for the kitchen (ticking it also unticks service)
        useService: false,     // service and PB1 are ticked per sale, unticked by default
        useTax: false,
        bill: null,            // { id, label } when an open bill is loaded
        cartOpen: false,       // phone: cart panel
        draft: null,           // topping / note dialog: { line, product, isNew }
        pay: null,             // pay dialog: { amounts: {method: amount}, error }
        qris: null,            // the dynamic QRIS charge being paid: { id, status, amount, unique_code, ... }
        qrisBusy: false,
        qrisTimer: null,
        split: null,           // { key: qty paid now } while splitting the bill
        done: null,            // last paid sale, for the receipt buttons
        bills: null,           // open bill list dialog
        shiftForm: { cash: '' },
        busy: false,
        error: '',
        queue: [],
        online: navigator.onLine,
        scan: null,            // the barcode scanner dialog: { error, msg, ok, manual }
        stopScan: null,
        showPhotos: true,      // tiles with a photo (or icon) on top; off = compact tiles

        init() {
            // The cart survives a reload, a locked phone or a dropped connection.
            const saved = this.read(cartKey, null);
            if (saved) {
                this.cart = saved.cart || []; this.disc = saved.disc || (saved.discount > 0 ? { kind: 'amount', value: saved.discount, reason: '', pin: '' } : null); this.bill = saved.bill || null; this.takeaway = !!saved.takeaway; this.useService = !!saved.useService; this.useTax = !!saved.useTax;
                lineKey = this.cart.reduce((m, l) => Math.max(m, l.key), 0) + 1;
            }
            this.$watch(() => JSON.stringify([this.cart, this.disc, this.bill, this.takeaway, this.useService, this.useTax]),
                () => this.write(cartKey, { cart: this.cart, disc: this.disc, bill: this.bill, takeaway: this.takeaway, useService: this.useService, useTax: this.useTax }));
            this.$watch('pay', v => { if (!v) this.qrisStop(); });
            this.$watch(() => this.pay && this.pay.amounts.qris_dinamis, v => { if (this.qris && Math.round(Number(v) || 0) !== this.qris.requested_amount) this.qrisStop(); });
            this.showPhotos = this.read('pos_photos2', true) !== false;
            this.$watch('showPhotos', v => this.write('pos_photos2', v));
            this.queue = this.read(queueKey, []);
            try { localStorage.setItem(catalogKey, JSON.stringify(this.catalog)); } catch (e) {}
            window.addEventListener('online', () => { this.online = true; this.flush(); });
            window.addEventListener('offline', () => { this.online = false; });
            setInterval(() => this.flush(), 20000);
            this.flush();
        },

        // --- helpers --------------------------------------------------------------------------
        money(v) { return 'Rp' + rupiah.format(Math.round(v || 0)); },
        read(key, fallback) { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch (e) { return fallback; } },
        write(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) {} },
        async send(url, method, body) {
            const res = await fetch(url, {
                method,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: body ? JSON.stringify({ outlet: this.outletId, ...body }) : undefined,
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const err = new Error(data.message || 'Gagal (' + res.status + ')');
                err.status = res.status;
                err.details = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || '');
                throw err;
            }
            return data;
        },
        get products() {
            const q = this.search.trim().toLowerCase();
            return this.catalog.products.filter(p =>
                (this.category === null || p.category_id === this.category) &&
                (!q || p.name.toLowerCase().includes(q) || (p.sku || '').toLowerCase() === q || (p.barcode || '').toLowerCase() === q));
        },

        // --- cart -----------------------------------------------------------------------------
        lineUnit(l) { return l.price + l.toppings.reduce((s, t) => s + t.price * t.qty, 0); },
        lineTotal(l) { return l.qty * this.lineUnit(l); },
        get count() { return this.cart.reduce((s, l) => s + l.qty, 0); },
        // Each category keeps one colour (in catalog order) on its tiles and its filter button; the name is always beside it.
        catTone(categoryId, part = 'border') {
            const i = this.catalog.categories.findIndex(c => c.id === categoryId);
            const tones = {
                border: ['border-l-brand-500', 'border-l-kunyit-500', 'border-l-telang-500', 'border-l-ungu-500'],
                dot: ['bg-brand-500', 'bg-kunyit-500', 'bg-telang-500', 'bg-ungu-500'],
                soft: ['bg-brand-50 text-brand-400', 'bg-kunyit-50 text-kunyit-400', 'bg-telang-50 text-telang-400', 'bg-ungu-50 text-ungu-400'],
            };
            return i < 0 ? ({ border: 'border-l-stone-300', dot: 'bg-stone-300', soft: 'bg-stone-100 text-stone-400' })[part] : tones[part][i % 4];
        },
        get subtotal() { return this.cart.reduce((s, l) => s + this.lineTotal(l), 0); },
        // The discount in rupiah (the server decides the real figure; this is what the screen shows).
        get discount() {
            const d = this.disc, sub = this.subtotal;
            if (!d) return 0;
            if (d.kind === 'promo') return this.promoAmount(d.promo, sub);
            if (d.kind === 'percent') return Math.round(sub * d.value) / 100;
            return Math.min(sub, Number(d.value) || 0);
        },
        promoAmount(p, sub) {
            if (p.type === 'percent') {
                const a = Math.round(sub * p.value) / 100;
                return Math.min(p.max_discount > 0 ? Math.min(a, p.max_discount) : a, sub);
            }
            return Math.min(p.value, sub);
        },
        // Why a promo cannot be used right now on this device (null = fine); the server checks again.
        promoProblem(p) {
            const n = new Date(), ymd = n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0');
            const hm = String(n.getHours()).padStart(2, '0') + ':' + String(n.getMinutes()).padStart(2, '0');
            if ((p.starts_on && ymd < p.starts_on) || (p.ends_on && ymd > p.ends_on)) return 'Di luar masa berlaku';
            if (p.days && !p.days.map(Number).includes(n.getDay() || 7)) return 'Tidak berlaku hari ini';
            if (p.time_from && p.time_to) {
                const inside = p.time_from <= p.time_to ? (hm >= p.time_from && hm <= p.time_to) : (hm >= p.time_from || hm <= p.time_to);
                if (!inside) return 'Hanya jam ' + p.time_from + '-' + p.time_to;
            }
            if (this.subtotal < p.min_spend) return 'Minimal belanja ' + this.money(p.min_spend);
            return null;
        },
        get discountBody() {
            const d = this.disc;
            if (!d || this.split) return {};
            if (d.kind === 'promo') return { promo_id: d.promo.id };
            const extra = { discount_reason: d.reason || '', discount_pin: d.pin || '' };
            return d.kind === 'percent' ? { discount_percent: d.value, ...extra } : { discount: Number(d.value) || 0, ...extra };
        },
        openDiscount() {
            const d = this.disc;
            this.discountSheet = { kind: d && d.kind !== 'promo' ? d.kind : 'percent', value: d && d.kind !== 'promo' ? d.value : '', reason: d && d.reason || '', pin: '', code: '', error: '' };
        },
        // Manual discount in the dialog: does it need a supervisor's PIN?
        get discountNeedsPin() {
            const s = this.discountSheet, c = this.boot.discount;
            if (!s || this.boot.can.discount || !c.approvals || !(Number(s.value) > 0) || this.subtotal <= 0) return false;
            const pct = s.kind === 'percent' ? Number(s.value) : Number(s.value) / this.subtotal * 100;
            return pct > c.limit + 0.0001;
        },
        applyPromo(p) {
            this.disc = { kind: 'promo', promo: p, value: 0, reason: '', pin: '' };
            this.discountSheet = null;
        },
        applyCode() {
            const s = this.discountSheet, p = this.boot.discount.promos.find(x => x.code && x.code === (s.code || '').trim().toLowerCase());
            if (!p) { s.error = 'Kode voucher tidak ditemukan.'; return; }
            const why = this.promoProblem(p);
            if (why) { s.error = why + '.'; return; }
            this.applyPromo(p);
        },
        applyManual() {
            const s = this.discountSheet, v = Number(s.value) || 0;
            if (v <= 0) { s.error = 'Isi besar diskon.'; return; }
            if (s.kind === 'percent' && v > 100) { s.error = 'Persen tidak boleh lebih dari 100.'; return; }
            if (s.kind === 'amount' && v > this.subtotal) { s.error = 'Diskon melebihi total belanja.'; return; }
            if (!this.boot.can.discount && !s.reason.trim()) { s.error = 'Tulis alasan diskon.'; return; }
            if (this.discountNeedsPin) {
                if (!this.online) { s.error = 'Diskon di atas batas perlu PIN atasan dan harus online.'; return; }
                if (!s.pin) { s.error = 'Minta atasan memasukkan PIN.'; return; }
            }
            this.disc = { kind: s.kind, value: v, reason: s.reason.trim(), pin: this.discountNeedsPin ? s.pin : '' };
            this.discountSheet = null;
        },
        clearDiscount() { this.disc = null; },
        get base() { return Math.max(0, this.subtotal - (Number(this.discount) || 0)); },
        get total() { return this.charges(this.base).total; },
        // Same math as App\Support\Charges (the server's figure is what gets saved).
        charges(base) {
            const c = this.boot.charges, sr = this.useService ? Number(c.serviceRate) || 0 : 0, tr = this.useTax ? Number(c.taxRate) || 0 : 0;
            if (c.included) {
                const tax = Math.round(base * tr / (100 + tr));
                return { service: Math.round((base - tax) * sr / (100 + sr)), tax, total: base, sr, tr };
            }
            const service = Math.round(base * sr / 100), tax = Math.round((base + service) * tr / 100);
            return { service, tax, total: base + service + tax, sr, tr };
        },
        get dueCharges() { return this.charges(this.split ? this.splitBase : this.base); },
        pct(v) { return String(Number(v)).replace('.', ',') + '%'; },

        // --- barcode: the phone or tablet camera, or a scanner that types like a keyboard -------------
        /** In the Android app the phone's own code scanner runs (no HTTPS needed): scan, add, scan again until closed. */
        async nativeScan() {
            while (!this.draft) {
                let code;
                try { code = await scanNative(); }
                catch (e) { if (e.message !== 'batal') this.error = e.message; return; }
                this.onCode(code);
            }
        },
        async openScan() {
            if (!window.isSecureContext && window.HgNative && window.HgNative.scan) return this.nativeScan();   // plain http has no camera in a WebView
            this.scan = { error: '', msg: 'Arahkan kamera ke barcode produk', ok: true, manual: '' };
            await this.$nextTick();
            try { this.stopScan = await startScanner(this.$refs.scanVideo, code => this.onCode(code, true)); }
            catch (e) { if (this.scan) this.scan.error = scanError(e); }
        },
        closeScan() {
            try { this.stopScan && this.stopScan(); } catch (e) { /* already stopped */ }
            this.stopScan = null; this.scan = null;
        },
        /** A barcode (or SKU) read: add that menu to the cart. The camera sees one code many times a second: the same code counts again only after it left the view for a moment. */
        onCode(raw, fromCamera = false) {
            const code = String(raw || '').trim();
            if (!code) return;
            const now = Date.now(), gap = now - (this.lastAt || 0);
            this.lastAt = now;   // every sighting counts, so a code held steadily in view stays "the same scan"
            if (fromCamera && code === this.lastCode && gap < 1500) return;
            this.lastCode = code;
            const p = this.catalog.products.find(x => x.barcode === code || (x.sku && x.sku === code));
            if (!p) {
                beep(false);
                const msg = 'Kode ' + code + ' tidak ada di menu.';
                if (this.scan) { this.scan.ok = false; this.scan.msg = msg; } else { this.error = msg; }
                return;
            }
            if (p.toppings.length && this.scan) this.closeScan();   // a menu with toppings needs the choice dialog
            this.add(p);
            beep(true);
            if (this.scan) { this.scan.ok = true; this.scan.msg = '+ ' + p.name; }
        },
        scanManual() { const s = this.scan; if (!s || !s.manual) return; const c = s.manual; s.manual = ''; this.onCode(c); },
        /** Enter in the search box: a keyboard-style scanner sends the code and Enter. */
        searchEnter() {
            const q = this.search.trim();
            if (q && this.catalog.products.some(x => x.barcode === q || (x.sku && x.sku === q))) { this.onCode(q); this.search = ''; }
        },

        add(p) {
            if (p.toppings.length) {
                this.draft = { isNew: true, product: p, line: { key: lineKey++, product_id: p.id, name: p.name, price: p.price, qty: 1, note: '', toppings: [] } };
                return;
            }
            const same = this.cart.find(l => l.product_id === p.id && !l.note && !l.toppings.length);
            if (same) { same.qty++; } else { this.cart.push({ key: lineKey++, product_id: p.id, name: p.name, price: p.price, qty: 1, note: '', toppings: [] }); }
        },
        edit(l) {
            const p = this.catalog.products.find(x => x.id === l.product_id) || { toppings: [] };
            this.draft = { isNew: false, product: p, line: JSON.parse(JSON.stringify(l)) };
        },
        toppingQty(t) { const x = this.draft.line.toppings.find(y => y.id === t.id); return x ? x.qty : 0; },
        setTopping(t, d) {
            const line = this.draft.line;
            const x = line.toppings.find(y => y.id === t.id);
            if (x) { x.qty = Math.max(0, x.qty + d); if (!x.qty) line.toppings.splice(line.toppings.indexOf(x), 1); }
            else if (d > 0) line.toppings.push({ id: t.id, name: t.name, price: t.price, qty: 1 });
        },
        saveDraft() {
            const l = this.draft.line;
            l.qty = Math.max(1, Math.round(Number(l.qty) || 1));
            if (this.draft.isNew) { this.cart.push(l); } else {
                const i = this.cart.findIndex(x => x.key === l.key);
                if (i >= 0) this.cart.splice(i, 1, l);
            }
            this.draft = null;
        },
        step(l, d) { l.qty += d; if (l.qty <= 0) this.cart.splice(this.cart.indexOf(l), 1); },
        clear() {
            if (this.cart.length && !confirm('Kosongkan keranjang?')) return;
            this.cart = []; this.disc = null; this.bill = null; this.split = null; this.takeaway = false; this.useService = false; this.useTax = false;
        },
        items(lines) {
            return lines.map(l => ({ product_id: l.product_id, qty: l.qty, note: l.note || null, toppings: l.toppings.map(t => ({ product_id: t.id, qty: t.qty })) }));
        },

        // --- split bill -------------------------------------------------------------------------
        startSplit() {
            if (!this.cart.length) return;
            this.split = Object.fromEntries(this.cart.map(l => [l.key, 0]));
        },
        splitLines() {
            return this.cart.filter(l => this.split[l.key] > 0).map(l => ({ ...l, qty: Math.min(l.qty, this.split[l.key]) }));
        },
        get splitBase() { return this.split ? this.splitLines().reduce((s, l) => s + this.lineTotal(l), 0) : 0; },
        get splitTotal() { return this.split ? this.charges(this.splitBase).total : 0; },

        // --- paying -----------------------------------------------------------------------------
        get due() { return this.split ? this.splitTotal : this.total; },
        openPay() {
            this.error = '';
            if (!this.shift) { this.error = 'Buka shift dulu.'; return; }
            if (this.split && !this.splitLines().length) { this.error = 'Pilih item yang dibayar sekarang.'; return; }
            if (!this.split && !this.cart.length) return;
            const first = this.payMethods.find(m => m.key === 'cash') || this.payMethods[0];
            this.pay = { amounts: { [first.key]: this.due }, error: '' };
        },
        get paidSum() { return this.pay ? Object.values(this.pay.amounts).reduce((s, v) => s + (Number(v) || 0), 0) : 0; },
        get change() { return Math.max(0, this.paidSum - this.due); },
        toggleMethod(m) {
            if (m in this.pay.amounts) { delete this.pay.amounts[m]; this.pay.amounts = { ...this.pay.amounts }; return; }
            // Already covered: the tap means "pay with this instead". Otherwise it pays what is still missing.
            this.pay.amounts = this.paidSum >= this.due ? { [m]: this.due } : { ...this.pay.amounts, [m]: this.due - this.paidSum };
        },
        quickCash(v) { this.pay.amounts = { ...this.pay.amounts, cash: v }; },
        cashSuggestions() {
            const d = this.due, out = new Set([d]);
            for (const n of [10000, 20000, 50000, 100000]) out.add(Math.ceil(d / n) * n);
            return [...out].filter(v => v >= d).sort((a, b) => a - b).slice(0, 5);
        },
        // --- dynamic QRIS: ask for a code, wait until the provider says it is paid -------------------
        async qrisCreate() {
            const amount = Math.round(Number(this.pay.amounts.qris_dinamis) || 0);
            if (amount < 1) { this.pay.error = 'Isi nominal QRIS dinamis.'; return; }
            if (!this.online) { this.pay.error = 'QRIS dinamis butuh internet. Pakai cara bayar lain.'; return; }
            this.qrisBusy = true; this.pay.error = '';
            try {
                const r = await this.send(this.boot.urls.qris, 'POST', { amount });
                this.qris = { ...r, img: this.boot.urls.qris + '/' + r.id + '/qr' };
                this.qrisPoll();
            } catch (e) { this.pay.error = e.details || e.message; }
            finally { this.qrisBusy = false; }
        },
        qrisPoll() {
            clearTimeout(this.qrisTimer);
            const q = this.qris;
            if (!q || q.status !== 'pending') return;
            this.qrisTimer = setTimeout(async () => {
                try {
                    const r = await this.send(this.boot.urls.qris + '/' + q.id, 'GET');
                    if (this.qris && this.qris.id === q.id) this.qris = { ...this.qris, ...r };
                } catch (e) { /* keep waiting */ }
                this.qrisPoll();
            }, 3000);
        },
        qrisStop() { clearTimeout(this.qrisTimer); this.qris = null; },
        async qrisSimulate() {
            try { this.qris = { ...this.qris, ...(await this.send(this.boot.urls.qris + '/' + this.qris.id + '/simulate', 'POST', {})) }; }
            catch (e) { this.pay.error = e.details || e.message; }
        },
        get qrisPaid() { return !!this.qris && this.qris.status === 'paid'; },
        async confirmPay() {
            if (this.busy) return;
            if (Number(this.pay && this.pay.amounts.qris_dinamis) > 0 && !(this.qrisPaid && this.qris.requested_amount === Math.round(Number(this.pay.amounts.qris_dinamis)))) {
                this.pay.error = 'QRIS dinamis belum dibayar. Buat kode QR dan tunggu sampai lunas.'; return;
            }
            const lines = this.split ? this.splitLines() : this.cart;
            const body = {
                client_uuid: uuid(),
                items: this.items(lines),
                ...this.discountBody,
                payments: Object.entries(this.pay.amounts).map(([method, amount]) => ({ method, amount: Number(amount) || 0 })),
                sale_id: this.bill ? this.bill.id : null,
                takeaway: this.takeaway, charge_service: this.useService, charge_tax: this.useTax,
                qris_id: this.qrisPaid ? this.qris.id : null,
            };
            this.busy = true; this.pay.error = '';
            try {
                const sale = await this.send(this.boot.urls.checkout, 'POST', body);
                this.finish(sale, lines);
            } catch (e) {
                if (e.status) { this.pay.error = e.details || e.message; }
                else {
                    // No connection: keep it on this device and send it later with the same uuid.
                    this.queue.push({ body: { outlet: this.outletId, ...body }, total: this.due, at: new Date().toISOString() });
                    this.write(queueKey, this.queue);
                    this.finish({ offline: true, number: 'Tersimpan offline', total: this.due, change: this.change }, lines);
                }
            } finally { this.busy = false; }
        },
        finish(sale, paidLines) {
            if (this.split) {
                for (const p of paidLines) {
                    const l = this.cart.find(x => x.key === p.key);
                    l.qty -= p.qty;
                }
                this.cart = this.cart.filter(l => l.qty > 0);
            } else { this.cart = []; this.disc = null; this.takeaway = false; this.useService = false; this.useTax = false; }
            this.split = null; this.bill = null; this.pay = null; this.cartOpen = false;
            this.done = { ...sale, phone: '' };
        },
        async flush() {
            if (!this.queue.length || !navigator.onLine) return;
            const rest = [];
            for (const q of this.queue) {
                if (q.failed) { rest.push(q); continue; } // refused by the server: shown, not resent
                try { await this.send(this.boot.urls.checkout, 'POST', q.body); }
                catch (e) { rest.push(e.status ? { ...q, failed: e.details || e.message } : q); }
            }
            this.queue = rest;
            this.write(queueKey, this.queue);
        },
        get failed() { return this.queue.filter(q => q.failed); },
        dropFailed() {
            if (!confirm('Hapus penjualan offline yang ditolak server dari perangkat ini? Catat dulu bila perlu.')) return;
            this.queue = this.queue.filter(q => !q.failed);
            this.write(queueKey, this.queue);
        },

        // --- receipts -----------------------------------------------------------------------------
        print() { window.open(this.done.receipt + '?print=1', '_blank', 'noopener'); },
        async bluetooth() {
            try { const r = await this.send(this.done.escpos, 'GET'); await sendIntent(r.intent); }
            catch (e) { this.error = 'Struk Bluetooth gagal: ' + (e.message || e); }
        },
        async kitchenBluetooth() {
            try { const r = await this.send(this.done.kitchen.escpos, 'GET'); await sendIntent(r.intent); }
            catch (e) { this.error = 'Tiket dapur Bluetooth gagal: ' + (e.message || e); }
        },
        async whatsapp() {
            const digits = (this.done.phone || '').replace(/\D/g, '').replace(/^0/, '62');
            if (digits.length < 9) { this.error = 'Isi nomor WhatsApp pelanggan.'; return; }
            const w = window.open('', '_blank');
            try { const r = await this.send(this.done.whatsapp, 'GET'); w.location = 'https://wa.me/' + digits + '?text=' + encodeURIComponent(r.text); }
            catch (e) { w.close(); this.error = 'Gagal menyiapkan pesan: ' + e.message; }
        },

        // --- open bills ---------------------------------------------------------------------------
        async listBills() {
            this.error = '';
            try { this.bills = await this.send(this.boot.urls.bills + '?outlet=' + this.outletId, 'GET'); }
            catch (e) { this.error = e.details || e.message; }
        },
        async saveBill() {
            if (!this.cart.length) return;
            const label = prompt('Nama open bill (mis. Meja 3, Pak Budi):', this.bill ? this.bill.label : '');
            if (!label) return;
            try {
                await this.send(this.boot.urls.bill, 'POST', { items: this.items(this.cart), label, sale_id: this.bill ? this.bill.id : null, takeaway: this.takeaway, charge_service: this.useService, charge_tax: this.useTax });
                this.cart = []; this.bill = null; this.disc = null; this.takeaway = false; this.useService = false; this.useTax = false;
            } catch (e) { this.error = e.details || e.message; }
        },
        async loadBill(b) {
            if (this.cart.length && !confirm('Keranjang sekarang akan diganti dengan open bill ini. Lanjut?')) return;
            try {
                const data = await this.send(this.boot.urls.bill + '/' + b.id, 'GET');
                this.cart = data.lines.map(l => ({ key: lineKey++, ...l, note: l.note || '', toppings: l.toppings }));
                this.bill = { id: data.id, label: data.label }; this.bills = null; this.split = null; this.takeaway = !!data.takeaway; this.useService = !!data.charge_service; this.useTax = !!data.charge_tax;
            } catch (e) { this.error = e.details || e.message; }
        },
        async deleteBill(b) {
            if (!confirm('Hapus open bill ' + b.label + '?')) return;
            try { await this.send(this.boot.urls.bill + '/' + b.id, 'DELETE', {}); this.bills = this.bills.filter(x => x.id !== b.id); }
            catch (e) { this.error = e.details || e.message; }
        },

        // --- shift ------------------------------------------------------------------------------
        async openShift() {
            this.error = '';
            try {
                this.shift = await this.send(this.boot.urls.shiftOpen, 'POST', { opening_cash: Number(this.shiftForm.cash) || 0 });
            } catch (e) { this.error = e.details || e.message; }
        },
    };
}
