import {
    cancelTransaction,
    downloadTransactionDocument,
    getTransaction,
} from '../../../api/transactions.js';
import { createElement, createStatusBadge, formatDateTime } from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliTransactionPage() {
    const id = document.querySelector('[data-transaction-id]')?.dataset.transactionId;
    const target = document.querySelector('[data-transaction-detail]');
    const downloadButton = document.querySelector('[data-download-document]');
    const cancelButton = document.querySelector('[data-cancel-transaction]');

    if (!id || !target) {
        return;
    }

    downloadButton?.addEventListener('click', downloadDocument);
    cancelButton?.addEventListener('click', cancelRequest);
    loadTransaction();

    async function loadTransaction() {
        try {
            const { data } = await getTransaction(id);
            renderTransaction(data.transaction);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    async function downloadDocument() {
        downloadButton.disabled = true;
        try {
            const blob = await downloadTransactionDocument(id);
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `izin-${document.querySelector('[data-permission-number]')?.textContent.replaceAll('/', '-') || id}.pdf`;
            document.body.append(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            downloadButton.disabled = false;
        }
    }

    async function cancelRequest() {
        if (!window.confirm('Batalkan permohonan izin ini?')) {
            return;
        }

        cancelButton.disabled = true;
        try {
            const { message } = await cancelTransaction(id);
            showToast(message);
            await loadTransaction();
        } catch (error) {
            showToast(error.message, 'error');
            cancelButton.disabled = false;
        }
    }

    function renderTransaction(transaction) {
        target.replaceChildren();
        const summary = createElement('article', '', 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm');
        const heading = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3');
        const identity = createElement('div');
        const permissionNumber = createElement('h2', transaction.permission_number, 'text-lg font-semibold text-slate-900');
        permissionNumber.dataset.permissionNumber = '';
        identity.append(
            permissionNumber,
            createElement('p', `${transaction.item.name} · ${transaction.item.nis}`, 'mt-1 text-sm text-slate-600'),
        );
        heading.append(identity, createStatusBadge(transaction.status));
        const details = createElement('dl', '', 'mt-5 grid gap-4 sm:grid-cols-2');
        details.append(
            createTerm('Waktu keluar', formatDateTime(transaction.leave_date)),
            createTerm('Waktu kembali', formatDateTime(transaction.return_date)),
            createTerm('Pemohon', transaction.requested_by.name),
            createTerm('Alasan', transaction.reason),
        );
        if (transaction.reject_reason) {
            details.append(createTerm('Alasan penolakan', transaction.reject_reason));
        }

        const witnesses = createElement('div', '', 'mt-5 border-t border-slate-100 pt-4');
        witnesses.append(createElement('h3', 'Keputusan saksi', 'font-semibold text-slate-900'));
        const witnessList = createElement('ul', '', 'mt-3 flex flex-col gap-2');
        for (const witness of transaction.witnesses ?? []) {
            const row = createElement('li', '', 'flex flex-wrap items-center justify-between gap-3 text-sm');
            const role = witness.role === 'satpam' ? 'Satpam' : 'Pengurus';
            const description = witness.witness_name ? `${role} · ${witness.witness_name}` : role;
            row.append(createElement('span', description, 'text-slate-700'), createStatusBadge(witness.decision));
            if (witness.note) {
                row.append(createElement('span', witness.note, 'w-full text-slate-500'));
            }
            witnessList.append(row);
        }
        witnesses.append(witnessList);
        summary.append(heading, details, witnesses);
        target.append(summary);

        if (downloadButton) {
            downloadButton.disabled = transaction.status !== 'disetujui';
        }
        if (cancelButton) {
            cancelButton.disabled = transaction.status !== 'diajukan';
        }
    }
}

function createTerm(label, value) {
    const wrapper = createElement('div');
    wrapper.append(
        createElement('dt', label, 'text-xs font-medium uppercase tracking-wide text-slate-500'),
        createElement('dd', value || '—', 'mt-1 text-sm text-slate-800'),
    );

    return wrapper;
}
