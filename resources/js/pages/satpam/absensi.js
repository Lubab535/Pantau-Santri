import { listAttendances } from '../../api/attendances.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
    formatDateTime,
} from '../../components/display.js';
import { showToast } from '../../components/toast.js';

export function initializeSatpamAttendancePage() {
    const form = document.querySelector('[data-attendance-filters]');
    const tbody = document.querySelector('[data-attendances-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries(
            [...new FormData(form).entries()]
                .map(([key, value]) => [key, value.toString().trim()])
                .filter(([, value]) => value !== ''),
        );
        loadPage(1);
    });

    loadPage(1);

    async function loadPage(page) {
        try {
            const { data, meta } = await listAttendances({ ...filters, page, per_page: 15 });
            renderAttendances(data.attendances ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderAttendances(attendances) {
        if (!tbody) {
            return;
        }
        if (attendances.length === 0) {
            createEmptyRow(tbody, 7, 'Belum ada catatan absensi.');
            return;
        }

        const rows = attendances.map((attendance) => {
            const row = createElement('tr', '', 'text-slate-700');
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(attendance.item.status));
            const lateText = attendance.is_late ? `Terlambat ${attendance.late_minutes} menit` : 'Tepat waktu';
            const lateStatus = createElement('span', ` · ${lateText}`, 'ml-1 text-xs text-slate-600');
            statusCell.append(lateStatus);
            row.append(
                createTableCell(formatDateTime(attendance.scanned_at)),
                createTableCell(attendance.item.name),
                createTableCell(attendance.item.nis),
                createTableCell(attendance.direction === 'keluar' ? 'Keluar' : 'Masuk'),
                statusCell,
                createTableCell(attendance.scanned_by.name),
                createTableCell(attendance.transaction?.permission_number ?? '—'),
            );
            return row;
        });

        tbody.replaceChildren(...rows);
    }
}
