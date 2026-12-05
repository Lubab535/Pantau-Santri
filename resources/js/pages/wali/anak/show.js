import { listItems } from '../../../api/items.js';
import { createElement, createStatusBadge } from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliChildPage() {
    const target = document.querySelector('[data-children-list]');

    if (!target) {
        return;
    }

    listItems({ per_page: 100, page: 1 })
        .then(({ data }) => renderChildren(data.items ?? []))
        .catch((error) => showToast(error.message, 'error'));

    function renderChildren(items) {
        target.replaceChildren();
        if (items.length === 0) {
            target.append(createElement('p', 'Belum ada data anak yang terhubung ke akun ini.', 'text-sm text-slate-500'));
            return;
        }

        for (const item of items) {
            const card = createElement('article', '', 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm');
            const header = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-5');
            const identity = createElement('div');
            identity.append(
                createElement('h2', item.name, 'text-lg font-semibold text-slate-900'),
                createElement('p', `NIS ${item.nis}`, 'mt-1 text-sm text-slate-500'),
            );
            header.append(identity, createStatusBadge(item.status_category?.name));
            const details = createElement('dl', '', 'grid gap-4 p-5 sm:grid-cols-2');
            details.append(
                createTerm('Kamar', item.room || 'Belum ditentukan'),
                createTerm('Jenis kelamin', item.gender === 'L' ? 'Laki-laki' : 'Perempuan'),
                createTerm('Tanggal lahir', item.birth_date || '—'),
                createTerm('Kategori tunggakan', item.tunggakan_category?.name || '—'),
                createTerm('Performa belajar', item.performa_category?.name || 'Belum ada nilai'),
            );
            card.append(header, details);
            target.append(card);
        }
    }
}

function createTerm(label, value) {
    const wrapper = createElement('div');
    wrapper.append(
        createElement('dt', label, 'text-xs font-medium uppercase tracking-wide text-slate-500'),
        createElement('dd', value, 'mt-1 text-sm text-slate-800'),
    );

    return wrapper;
}
