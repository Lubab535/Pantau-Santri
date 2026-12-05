import { listItems } from '../../api/items.js';
import { createElement, createPagination, createStatusBadge } from '../../components/display.js';
import { showToast } from '../../components/toast.js';

export function initializeSatpamStudentCheckPage() {
    const form = document.querySelector('[data-student-search]');
    const results = document.querySelector('[data-student-results]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let search = '';

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        search = new FormData(form).get('search')?.toString().trim() ?? '';
        loadPage(1);
    });

    async function loadPage(page) {
        if (!search) {
            if (results) {
                results.replaceChildren(createElement('p', 'Masukkan nama atau NIS untuk memulai pencarian.', 'text-sm text-slate-500'));
            }
            updatePagination({ current_page: 1, last_page: 1, total: 0 });

            return;
        }

        try {
            const { data, meta } = await listItems({ search, page, per_page: 12 });
            renderStudents(data.items ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderStudents(items) {
        if (!results) {
            return;
        }

        results.replaceChildren();
        if (items.length === 0) {
            results.append(createElement('p', 'Santri tidak ditemukan.', 'text-sm text-slate-500'));
            return;
        }

        for (const item of items) {
            const card = createElement('article', '', 'flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm');
            const top = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3');
            const identity = createElement('div');
            identity.append(
                createElement('h2', item.name, 'font-semibold text-slate-900'),
                createElement('p', `NIS ${item.nis}`, 'mt-1 text-sm text-slate-500'),
            );
            top.append(identity, createStatusBadge(item.status_category?.name));
            const room = item.room ? `Kamar ${item.room}` : 'Kamar belum ditentukan';
            card.append(top, createElement('p', room, 'text-sm text-slate-600'));
            results.append(card);
        }
    }
}
