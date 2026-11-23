// Layar Dapur: polls the open tickets, beeps when a new one arrives, marks tickets ready.
import sendIntent from './btprint';

export default function kitchen(boot) {
    let known = null;
    let audio = null;

    return {
        boot,
        waiting: [],
        ready: [],
        offset: 0,          // server clock minus this device's clock
        now: Date.now(),
        error: '',
        sound: true,

        init() {
            this.load();
            setInterval(() => this.load(), 8000);
            setInterval(() => { this.now = Date.now(); }, 15000);
        },

        async send(url, method = 'GET', body = null) {
            const res = await fetch(url, {
                method, credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: body ? JSON.stringify(body) : undefined,
            });
            if (!res.ok) throw new Error('Gagal (' + res.status + ')');
            return res.json();
        },

        async load() {
            try {
                const d = await this.send(this.boot.urls.data);
                this.offset = new Date(d.now).getTime() - Date.now();
                const ids = d.waiting.map(t => t.id);
                if (known && this.sound && ids.some(id => !known.includes(id))) this.beep();
                known = ids;
                this.waiting = d.waiting;
                this.ready = d.ready;
                this.error = '';
            } catch (e) { this.error = 'Tidak tersambung ke server. Mencoba lagi...'; }
        },

        minutes(t) { return Math.max(0, Math.floor((this.now + this.offset - new Date(t.at).getTime()) / 60000)); },
        late(t) { const m = this.minutes(t); return m >= 15 ? 'late' : (m >= 8 ? 'warn' : ''); },

        async mark(t, ready) {
            try { await this.send(this.boot.urls.base + '/' + t.id + '/siap', 'POST', { ready }); await this.load(); }
            catch (e) { this.error = 'Gagal menyimpan, coba lagi.'; }
        },
        print(t) { window.open(this.boot.urls.base + '/' + t.id + '/tiket?print=1', '_blank', 'noopener'); },
        async bluetooth(t) {
            try { const r = await this.send(this.boot.urls.base + '/' + t.id + '/escpos'); await sendIntent(r.intent); }
            catch (e) { this.error = 'Tiket Bluetooth gagal: ' + (e.message || e); }
        },

        beep() {
            try {
                audio = audio || new (window.AudioContext || window.webkitAudioContext)();
                const o = audio.createOscillator(), g = audio.createGain();
                o.frequency.value = 880; g.gain.value = 0.2;
                o.connect(g); g.connect(audio.destination);
                o.start(); o.stop(audio.currentTime + 0.3);
            } catch (e) {}
        },
    };
}
