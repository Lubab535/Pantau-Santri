import { scanAttendance } from '../api/attendances.js';

export function initializeQrScanner(form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const qrCode = new FormData(form).get('qr_code')?.toString().trim();

        if (!qrCode) {
            return;
        }

        form.dispatchEvent(new CustomEvent('qr-scan-start', { bubbles: true }));

        try {
            const response = await scanAttendance(qrCode);
            form.dispatchEvent(new CustomEvent('qr-scan-success', {
                bubbles: true,
                detail: response.data,
            }));
        } catch (error) {
            form.dispatchEvent(new CustomEvent('qr-scan-error', {
                bubbles: true,
                detail: error,
            }));
        }
    });
}
