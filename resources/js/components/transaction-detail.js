import { approveTransaction, getTransaction, rejectTransaction } from '../api/transactions.js';
import { createElement, createStatusBadge, formatDateTime } from './display.js';
import { showToast } from './toast.js';

export function initializeTransactionDetailPage(witnessRole) {
    const id = document.querySelector('[data-transaction-id]')?.dataset.transactionId;
    const target = document.querySelector('[data-transaction-detail]');
    const form = document.querySelector('[data-reject-form]');
    const approveButton = document.querySelector('[data-approve-transaction]');
    const heading = document.querySelector('[data-witness-role]');

    if (!id || !target) {
        return;
    }
    if (form) {
        form.classList.add('hidden');
    }
    if (approveButton) {
        approveButton.disabled = true;
    }
    if (heading) {
        heading.textContent = `Keputusan saksi ${witnessRole === 'satpam' ? 'Satpam' : 'Pengurus'}`;
    }

    approveButton?.addEventListener('click', async () => {
        approveButton.disabled = true;
        try {
            const { message } = await approveTransaction(id);
            showToast(message);
            await loadTransaction();
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            approveButton.disabled = false;
        }
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const note = new FormData(form).get('note')?.toString().trim() ?? '';
        if (!note) {
            showToast('Alasan penolakan wajib diisi.', 'error');
            return;
        }
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const { message } = await rejectTransaction(id, note);
            showToast(message);
            form.reset();
            await loadTransaction();
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            submit.disabled = false;
        }
    });
    loadTransaction();

    async function loadTransaction() {
        try {
            const { data } = await getTransaction(id);
            renderTransaction(data.transaction);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderTransaction(transaction) {
        target.replaceChildren();
        const summary = createElement('article', '', 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm');
        const headingRow = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3');
        const identity = createElement('div');
        identity.append(
            createElement('h2', transaction.permission_number, 'text-lg font-semibold text-slate-900'),
            createElement('p', `${transaction.item.name} · ${transaction.item.nis}`, 'mt-1 text-sm text-slate-600'),
        );
        headingRow.append(identity, createStatusBadge(transaction.status));
        const schedule = createElement('dl', '', 'mt-5 grid gap-4 sm:grid-cols-2');
        schedule.append(
            createTerm('Waktu keluar', formatDateTime(transaction.leave_date)),
            createTerm('Waktu kembali', formatDateTime(transaction.return_date)),
            createTerm('Pemohon', transaction.requested_by.name),
            createTerm('Alasan', transaction.reason),
        );
        if (transaction.reject_reason) {
            schedule.append(createTerm('Alasan penolakan', transaction.reject_reason));
        }
        const witnessSection = createElement('div', '', 'mt-5 border-t border-slate-100 pt-4');
        witnessSection.append(createElement('h3', 'Keputusan saksi', 'font-semibold text-slate-900'));
        const witnesses = createElement('ul', '', 'mt-3 flex flex-col gap-2');
        for (const witness of transaction.witnesses ?? []) {
            const row = createElement('li', '', 'flex flex-wrap items-center justify-between gap-3 text-sm');
            row.append(
                createElement('span', witness.role === 'satpam' ? 'Satpam' : 'Pengurus', 'text-slate-700'),
                createStatusBadge(witness.decision),
            );
            if (witness.witness_name) {
                row.append(createElement('span', witness.witness_name, 'text-slate-500'));
            }
            if (witness.note) {
                row.append(createElement('span', witness.note, 'w-full text-slate-500'));
            }
            witnesses.append(row);
        }
        witnessSection.append(witnesses);
        summary.append(headingRow, schedule, witnessSection);
        target.append(summary);

        const currentWitness = transaction.witnesses?.find((witness) => witness.role === witnessRole);
        const canDecide = transaction.status === 'diajukan' && currentWitness?.decision === 'menunggu';
        if (form) {
            form.classList.toggle('hidden', !canDecide);
        }
        if (approveButton) {
            approveButton.disabled = !canDecide;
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
