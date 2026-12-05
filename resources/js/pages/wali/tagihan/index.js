import { listPayments } from '../../../api/payments.js';
import {
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
    formatCurrency,
    formatDate,
    formatDateTime,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliPaymentPage() {
    const form = document.querySelector('[data-payment-filters]');
    const tbody = document.querySelector('[data-payments-body]');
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
            const { data, meta } = await listPayments({ ...filters, page, per_page: 15 });
            renderPayments(data.payments ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderPayments(payments) {
        if (!tbody) {
            return;
        }
        if (payments.length === 0) {
            createEmptyRow(tbody, 6, 'Belum ada tagihan untuk anak yang terhubung.');
            return;
        }

        const rows = payments.map((payment) => {
            const row = createElement('tr', '', 'text-slate-700');
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(payment.status));
            row.append(
                createTableCell(payment.title),
                createTableCell(`${payment.item.name} · ${payment.item.nis}`),
                createTableCell(formatCurrency(payment.amount)),
                createTableCell(formatDate(payment.due_date)),
                statusCell,
                createTableCell(formatDateTime(payment.paid_at)),
            );
            return row;
        });

        tbody.replaceChildren(...rows);
    }
}
