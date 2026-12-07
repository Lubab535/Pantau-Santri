import { cancelTransaction, listTransactions } from '../../../api/transactions.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
    formatDateTime,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliTransactionListPage() {
    const form = document.querySelector('[data-transaction-filters]');
    const tbody = document.querySelector('[data-transactions-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let status = '';

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        status = new FormData(form).get('status')?.toString() ?? '';
        loadPage(1);
    });
    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-cancel-id]');
        if (!button || !window.confirm('Batalkan permohonan izin ini?')) {
            return;
        }

        button.disabled = true;
        try {
            const { message } = await cancelTransaction(button.dataset.cancelId);
            showToast(message);
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
            button.disabled = false;
        }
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
            createEmptyRow(tbody, 7, 'Belum ada permohonan izin pada filter ini.');
            return;
        }

        const rows = transactions.map((transaction) => {
            const row = createElement('tr', '', 'text-slate-700');
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(transaction.status));
            const witnessCell = document.createElement('td');
            witnessCell.className = 'px-4 py-3';
            const decisions = (transaction.witnesses ?? []).map((witness) => {
                const label = witness.role === 'satpam' ? 'Satpam' : 'Pengurus';
                return `${label}: ${witness.decision}`;
            });
            witnessCell.textContent = decisions.join(' · ') || 'Menunggu saksi';
            const actions = document.createElement('td');
            actions.className = 'px-4 py-3';
            const link = createElement('a', 'Detail', 'font-medium text-emerald-800 hover:underline');
            const detailUrl = tbody.closest('table').dataset.detailUrl;
            link.href = detailUrl.replace('__ID__', encodeURIComponent(transaction.id));
            actions.append(link);
            if (transaction.status === 'diajukan') {
                const cancel = createElement('button', 'Batalkan', 'ml-3 font-medium text-rose-700 hover:underline');
                cancel.type = 'button';
                cancel.dataset.cancelId = transaction.id;
                actions.append(cancel);
            }
            row.append(
                createTableCell(transaction.permission_number),
                createTableCell(`${transaction.item.name} · ${transaction.item.nis}`),
                createTableCell(formatDateTime(transaction.leave_date)),
                createTableCell(formatDateTime(transaction.return_date)),
                statusCell,
                witnessCell,
                actions,
            );
            return row;
        });

        tbody.replaceChildren(...rows);
    }
}
