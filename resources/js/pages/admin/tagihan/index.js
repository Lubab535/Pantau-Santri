import { deletePayment, listPayments, markPaymentAsPaid } from '../../../api/payments.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
    formatCurrency,
    formatDate,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeAdminPaymentListPage() {
    const form = document.querySelector('[data-payment-filters]');
    const tbody = document.querySelector('[data-payments-body]');
    const formUrl = document.querySelector('[data-payment-form-url]')?.dataset.paymentFormUrl;
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries([...new FormData(form).entries()].filter(([, value]) => value !== ''));
        loadPage(1);
    });
    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-payment-action]');
        if (!button) {
            return;
        }
        const payment = JSON.parse(button.dataset.payment);
        if (button.dataset.paymentAction === 'edit') {
            window.location.assign(`${formUrl}?id=${encodeURIComponent(payment.id)}`);
            return;
        }
        const isPay = button.dataset.paymentAction === 'pay';
        const prompt = isPay ? `Catat tagihan "${payment.title}" sebagai lunas?` : `Hapus tagihan "${payment.title}"?`;
        if (!window.confirm(prompt)) {
            return;
        }
        button.disabled = true;
        try {
            const result = isPay ? await markPaymentAsPaid(payment.id) : await deletePayment(payment.id);
            showToast(result.message);
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
            button.disabled = false;
        }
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
            createEmptyRow(tbody, 7, 'Belum ada tagihan yang sesuai.');
            return;
        }
        tbody.replaceChildren(...payments.map((payment) => {
            const row = createElement('tr', '', 'text-slate-700');
            const status = document.createElement('td');
            status.className = 'px-4 py-3';
            status.append(createStatusBadge(payment.status));
            const actions = document.createElement('td');
            actions.className = 'whitespace-nowrap px-4 py-3';
            actions.append(actionButton('Ubah', 'edit', payment));
            if (payment.status !== 'lunas') {
                actions.append(actionButton('Catat lunas', 'pay', payment, 'ml-3'));
            }
            actions.append(actionButton('Hapus', 'delete', payment, 'ml-3 text-rose-700'));
            row.append(
                createTableCell(payment.title),
                createTableCell(`${payment.item.name} · ${payment.item.nis}`),
                createTableCell(formatCurrency(payment.amount)),
                createTableCell(formatDate(payment.due_date)),
                status,
                createTableCell(payment.recorded_by?.name || '—'),
                actions,
            );
            return row;
        }));
    }
}

function actionButton(label, action, payment, className = 'text-emerald-800') {
    const button = createElement('button', label, `text-sm font-medium hover:underline ${className}`);
    button.type = 'button';
    button.dataset.paymentAction = action;
    button.dataset.payment = JSON.stringify(payment);
    return button;
}
