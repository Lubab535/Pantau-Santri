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

export function initializeSatpamTransactionListPage() {
    const form = document.querySelector('[data-transaction-filters]');
    const tbody = document.querySelector('[data-transactions-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let status = '';

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        status = new FormData(form).get('status')?.toString() ?? '';
        loadPage(1);
    });

    loadPage(1);

    async function loadPage(page) {
        try {
            const params = { page, per_page: 15 };
            if (status) {
                params.status = status;
            }
            const { data, meta } = await listTransactions(params);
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
            createEmptyRow(tbody, 7, 'Tidak ada permohonan izin pada filter ini.');
            return;
        }

        const rows = transactions.map((transaction) => {
            const row = createElement('tr', '', 'text-slate-700');
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(transaction.status));
            const witness = transaction.witnesses?.find((detail) => detail.role === 'satpam');
            const witnessCell = document.createElement('td');
            witnessCell.className = 'px-4 py-3';
            witnessCell.append(createStatusBadge(witness?.decision ?? 'menunggu'));
            const link = createElement('a', 'Lihat detail', 'font-medium text-emerald-800 hover:underline');
            const detailUrl = tbody.closest('table').dataset.detailUrl;
            link.href = detailUrl.replace('__ID__', encodeURIComponent(transaction.id));
            const actionCell = document.createElement('td');
            actionCell.className = 'px-4 py-3';
            actionCell.append(link);
            row.append(
                createTableCell(transaction.permission_number),
                createTableCell(`${transaction.item.name} · ${transaction.item.nis}`),
                createTableCell(formatDateTime(transaction.leave_date)),
                createTableCell(formatDateTime(transaction.return_date)),
                statusCell,
                witnessCell,
                actionCell,
            );
            return row;
        });

        tbody.replaceChildren(...rows);
    }
}
