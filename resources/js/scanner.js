// Barcode scanning with the phone or tablet camera. The browser's own BarcodeDetector is used when it has
// the formats we need (Chrome on Android); otherwise ZXing is loaded on demand (iPhone, iPad, older browsers),
// so the kasir page does not carry it unless it is needed. The camera only works on HTTPS (or localhost).

const FORMATS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];

/**
 * Starts the camera in $video and calls onCode(text) for every barcode seen.
 * @returns {Promise<() => void>} a function that stops the camera
 */
export async function startScanner(video, onCode) {
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        throw new Error('INSECURE');
    }
    const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
    });
    video.srcObject = stream;
    video.setAttribute('playsinline', 'true');
    await video.play();

    let stopped = false;
    const stopStream = () => {
        stopped = true;
        stream.getTracks().forEach(t => t.stop());
        video.srcObject = null;
    };

    let detector = null;
    if ('BarcodeDetector' in window) {
        try {
            const have = await window.BarcodeDetector.getSupportedFormats();
            const want = FORMATS.filter(f => have.includes(f));
            if (want.length) detector = new window.BarcodeDetector({ formats: want });
        } catch (e) { detector = null; }
    }

    if (detector) {
        (async () => {
            while (!stopped) {
                try {
                    const found = await detector.detect(video);
                    if (found.length) onCode(found[0].rawValue);
                } catch (e) { /* a frame that could not be read */ }
                await new Promise(r => setTimeout(r, 150));
            }
        })();
        return stopStream;
    }

    // Only the formats a shop uses: trying every format on every frame is slow on a phone.
    const { BrowserMultiFormatReader } = await import('@zxing/browser');
    const { BarcodeFormat, DecodeHintType } = await import('@zxing/library');
    const hints = new Map([[DecodeHintType.POSSIBLE_FORMATS, [BarcodeFormat.EAN_13, BarcodeFormat.EAN_8, BarcodeFormat.UPC_A, BarcodeFormat.UPC_E, BarcodeFormat.CODE_128, BarcodeFormat.CODE_39, BarcodeFormat.QR_CODE]]]);
    const controls = await new BrowserMultiFormatReader(hints, { delayBetweenScanAttempts: 150 }).decodeFromStream(stream, video, result => {
        if (result) onCode(result.getText());
    });
    return () => { try { controls.stop(); } catch (e) { /* already stopped */ } stopStream(); };
}

/** A sentence for the cashier about why the camera did not start. */
export function scanError(e) {
    if (e && e.message === 'INSECURE') {
        return 'Kamera hanya bisa dipakai lewat alamat HTTPS. Buka sistem lewat alamat https:// (server online), atau ketik kodenya di bawah.';
    }
    const name = e && e.name;
    if (name === 'NotAllowedError' || name === 'SecurityError') return 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.';
    if (name === 'NotFoundError' || name === 'OverconstrainedError') return 'Kamera tidak ditemukan di perangkat ini.';
    if (name === 'NotReadableError') return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu coba lagi.';
    return 'Kamera tidak bisa dibuka. Ketik kodenya di bawah.';
}
