// Escáner de QR para el personal. Usa BarcodeDetector nativo (Chrome/Android) y jsQR como respaldo (iOS Safari).
// El QR solo contiene el número de tarjeta: la operación siempre la autoriza el servidor.
import jsQR from 'jsqr';
import { t } from './i18n';

const root = document.querySelector('[data-scanner]');

if (root) {
    const video = root.querySelector('video');
    const status = root.querySelector('[data-scanner-status]');
    const startButton = root.querySelector('[data-scanner-start]');
    const form = document.querySelector('[data-scanner-form]');
    const input = form.querySelector('input[name=code]');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let detector = null;

    const stop = () => {
        stream?.getTracks().forEach((t) => t.stop());
        stream = null;
        root.classList.remove('scanning');
    };

    const found = (value) => {
        stop();
        input.value = value.trim();
        status.textContent = t('Code read. Opening card…');
        form.requestSubmit();
    };

    const tick = async () => {
        if (!stream) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            try {
                if (detector) {
                    const codes = await detector.detect(video);
                    if (codes.length) return found(codes[0].rawValue);
                } else {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const image = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });
                    if (code?.data) return found(code.data);
                }
            } catch (e) {
                // fotograma no legible: continuar
            }
        }
        requestAnimationFrame(tick);
    };

    startButton?.addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            status.textContent = t('This browser does not allow camera access. Type the code manually.');
            return;
        }
        try {
            if ('BarcodeDetector' in window) {
                const formats = await window.BarcodeDetector.getSupportedFormats();
                if (formats.includes('qr_code')) detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            }
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            root.classList.add('scanning');
            status.textContent = t('Point the camera at the card’s QR code.');
            requestAnimationFrame(tick);
        } catch (e) {
            status.textContent = t('Could not open the camera (permission denied or no HTTPS). Type the code manually.');
        }
    });

    window.addEventListener('pagehide', stop);
}
