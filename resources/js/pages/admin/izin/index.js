import { listTransactions } from '../../../api/transactions.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
    formatDateTime,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeAdminTransactionListPage() {
    const form = document.querySelector('[data-transaction-filters]');
    const tbody = document.querySelector('[data-transactions-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries([...new FormData(form).entries()].filter(([, value]) => value !== ''));
        loadPage(1);
    });
    loadPage(1);

    async function loadPage(page) {
        try {
            const { data, meta } = await listTransactions({ ...filters, page, per_page: 15 });
            renderTransactions(data.transactions ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderTransactions(transactions) {
        if (!tbody) {
            return;
        }
        if (transactions.length === 0) {
            createEmptyRow(tbody, 8, 'Belum ada permohonan izin yang sesuai.');
            return;
        }
        const detailUrl = tbody.closest('table').dataset.detailUrl;
        tbody.replaceChildren(...transactions.map((transaction) => {
            const row = createElement('tr', '', 'text-slate-700');
            const status = document.createElement('td');
            status.className = 'px-4 py-3';
            status.append(createStatusBadge(transaction.status));
            const witness = transaction.witnesses?.find((entry) => entry.role === 'pengurus');
            const witnessCell = document.createElement('td');
            witnessCell.className = 'px-4 py-3';
            witnessCell.append(createStatusBadge(witness?.decision ?? 'menunggu'));
            const actions = document.createElement('td');
            actions.className = 'px-4 py-3';
            const link = createElement('a', 'Detail', 'font-medium text-emerald-800 hover:underline');
            link.href = detailUrl.replace('__ID__', encodeURIComponent(transaction.id));
            actions.append(link);
            row.append(
                createTableCell(transaction.permission_number),
                createTableCell(`${transaction.item.name} · ${transaction.item.nis}`),
                createTableCell(transaction.requested_by.name),
                createTableCell(formatDateTime(transaction.leave_date)),
                createTableCell(formatDateTime(transaction.return_date)),
                status,
                witnessCell,
                actions,
            );
            return row;
        }));
    }
}
