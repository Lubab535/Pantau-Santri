import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';
import { showToast } from './toast.js';

export function initializeQrScanner({ readerId, startButton, stopButton, manualForm, onScan }) {
    const reader = document.getElementById(readerId);

    if (!reader) {
        return;
    }

    const scanner = new Html5Qrcode(readerId, {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        verbose: false,
    });
    const status = document.querySelector('[data-scan-message]');
    let isRunning = false;
    let isProcessing = false;

    const setStatus = (message) => {
        if (status) {
            status.textContent = message;
        }
    };

    const stopCamera = async () => {
        if (!isRunning) {
            return;
        }

        await scanner.stop();
        scanner.clear();
        isRunning = false;
        if (startButton) {
            startButton.disabled = false;
        }
        if (stopButton) {
            stopButton.disabled = true;
        }
    };

    const processCode = async (qrCode) => {
        if (isProcessing || !qrCode) {
            return;
        }

        isProcessing = true;
        if (startButton) {
            startButton.disabled = true;
        }

        try {
            await stopCamera();
            await onScan(qrCode);
        } catch (error) {
            showToast(error.message, 'error');
            setStatus(error.message);
        } finally {
            isProcessing = false;
            if (startButton) {
                startButton.disabled = false;
            }
        }
    };

    startButton?.addEventListener('click', async () => {
        if (isRunning || isProcessing) {
            return;
        }

        setStatus('Meminta akses kamera…');
        startButton.disabled = true;

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decodedText) => processCode(decodedText),
                () => {},
            );
            isRunning = true;
            setStatus('Kamera aktif. Arahkan QR santri ke dalam bingkai.');
            if (stopButton) {
                stopButton.disabled = false;
            }
        } catch (error) {
            startButton.disabled = false;
            setStatus('Kamera tidak dapat dibuka. Periksa izin kamera atau gunakan input manual.');
            showToast(error.message || 'Kamera tidak dapat diakses dari peramban ini.', 'error');
        }
    });

    stopButton?.addEventListener('click', async () => {
        try {
            await stopCamera();
            setStatus('Pemindaian kamera dihentikan.');
        } catch (error) {
            showToast(error.message, 'error');
        }
    });

    manualForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const qrCode = new FormData(manualForm).get('qr_code')?.toString().trim();

        if (!qrCode) {
            showToast('Masukkan kode QR santri.', 'error');
            return;
        }

        await processCode(qrCode);
    });

    window.addEventListener('pagehide', () => {
        if (isRunning) {
            scanner.stop().catch((error) => console.error('Gagal menghentikan kamera pemindai.', error));
        }
    }, { once: true });
}
