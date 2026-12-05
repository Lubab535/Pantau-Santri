import { scanAttendance } from '../../api/attendances.js';
import { initializeQrScanner } from '../../components/qr-scanner.js';
import { createStatusBadge, formatDateTime } from '../../components/display.js';
import { showToast } from '../../components/toast.js';

export function initializeSatpamScanPage() {
    const result = document.querySelector('[data-scan-result]');

    initializeQrScanner({
        readerId: 'qr-reader',
        startButton: document.querySelector('[data-camera-start]'),
        stopButton: document.querySelector('[data-camera-stop]'),
        manualForm: document.querySelector('[data-qr-form]'),
        onScan: async (qrCode) => {
            const response = await scanAttendance(qrCode);
            const attendance = response.data.attendance;

            if (result) {
                result.classList.remove('hidden');
                result.querySelector('[data-result-message]').textContent = response.message;
                result.querySelector('[data-result-name]').textContent = attendance.item.name;
                const detail = result.querySelector('[data-result-details]');
                detail.replaceChildren(
                    document.createTextNode(`${attendance.item.nis} · ${attendance.direction === 'keluar' ? 'Keluar' : 'Masuk'} · ${formatDateTime(attendance.scanned_at)} · `),
                    createStatusBadge(attendance.item.status),
                );
                if (attendance.is_late) {
                    detail.append(document.createTextNode(` · Terlambat ${attendance.late_minutes} menit`));
                }
            }

            document.querySelector('[data-qr-form]')?.reset();
            const message = document.querySelector('[data-scan-message]');
            if (message) {
                message.textContent = response.message;
            }
            showToast(response.message);
        },
    });
}
