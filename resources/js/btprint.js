// Inside the Android app, ESC/POS goes straight to a paired Bluetooth printer (window.HgNative, see
// MainActivity.java); anywhere else keep the RawBT intent link.
let seq = 0;
const waiting = {};
window.__hgDone = (id, ok, message) => {
    const w = waiting[id]; delete waiting[id];
    if (w) ok ? w.resolve(message) : w.reject(new Error(message));
};
const call = (fn) => new Promise((resolve, reject) => { const id = ++seq; waiting[id] = { resolve, reject }; fn(id); });

export const nativeApp = () => !!window.HgNative;
export const scanNative = () => call((id) => window.HgNative.scan(id));   // resolves with the code; rejects 'batal' when closed
export const choosePrinter = () => call((id) => window.HgNative.choose(id));

export default function sendIntent(intent) {
    const m = /^intent:base64,([^#]*)#/.exec(intent);
    if (!window.HgNative || !m) { location.href = intent; return Promise.resolve(); }
    return call((id) => window.HgNative.print(id, m[1]));
}
