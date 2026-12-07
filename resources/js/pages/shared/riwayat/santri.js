import { getItem, getItemHistory } from '../../../api/items.js';
import {
    createEmptyRow,
    createStatusBadge,
    createTableCell,
    formatCurrency,
    formatDate,
    formatDateTime,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeSharedStudentHistoryPage() {
    const id = document.querySelector('[data-item-id]')?.dataset.itemId;
    const title = document.querySelector('[data-history-student-name]');
    if (!id) {
        return;
    }
    Promise.all([getItem(id), getItemHistory(id, { page: 1, per_page: 10 })])
        .then(([itemResponse, historyResponse]) => {
            const item = itemResponse.data.item;
            title.textContent = `${item.name} · NIS ${item.nis} — 10 data terbaru per bagian`;
            render(historyResponse.data);
        })
        .catch((error) => showToast(error.message, 'error'));

    function render(history) {
        const attendances = document.querySelector('[data-history-attendances-body]');
        const transactions = document.querySelector('[data-history-transactions-body]');
        const payments = document.querySelector('[data-history-payments-body]');
        const grades = document.querySelector('[data-history-grades-body]');
        fill(attendances, history.attendances, 4, (entry) => [
            formatDateTime(entry.scanned_at),
            entry.direction === 'masuk' ? 'Masuk' : 'Keluar',
            entry.is_late ? `${entry.late_minutes} menit` : 'Tidak terlambat',
            entry.note || '—',
        ]);
        fill(transactions, history.transactions, 4, (entry) => [
            entry.permission_number,
            formatDateTime(entry.leave_date),
            formatDateTime(entry.return_date),
            entry.status,
        ], 3);
        fill(payments, history.payments, 4, (entry) => [
            entry.title,
            formatCurrency(entry.amount),
            formatDate(entry.due_date),
            entry.status,
        ], 3);
        fill(grades, history.grades, 4, (entry) => [
            entry.subject,
            entry.assessment,
            entry.semester,
            entry.score,
        ], 3);
    }
}

function fill(tbody, entries, columns, getValues, statusColumn = -1) {
    if (!tbody) {
        return;
    }
    if (!entries?.length) {
        createEmptyRow(tbody, columns, 'Belum ada riwayat.');
        return;
    }
    tbody.replaceChildren(...entries.map((entry) => {
        const row = document.createElement('tr');
        row.className = 'text-slate-700';
        getValues(entry).forEach((value, index) => {
            const cell = createTableCell(value);
            if (index === statusColumn) {
                cell.replaceChildren(createStatusBadge(value));
            }
            row.append(cell);
        });
        return row;
    }));
}
