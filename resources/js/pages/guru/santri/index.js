import { listItems } from '../../../api/items.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeGuruStudentListPage() {
    const form = document.querySelector('[data-student-filters]');
    const tbody = document.querySelector('[data-students-body]');
    const urls = document.querySelector('[data-student-detail-url]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let search = '';

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        search = new FormData(form).get('search')?.toString().trim() ?? '';
        loadPage(1);
    });
    loadPage(1);

    async function loadPage(page) {
        try {
            const { data, meta } = await listItems({ search, page, per_page: 15 });
            renderItems(data.items ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderItems(items) {
        if (!tbody) {
            return;
        }
        if (items.length === 0) {
            createEmptyRow(tbody, 6, 'Tidak ada santri yang sesuai.');
            return;
        }
        tbody.replaceChildren(...items.map((item) => {
            const row = createElement('tr', '', 'text-slate-700');
            const name = createElement('a', item.name, 'font-medium text-emerald-800 hover:underline');
            name.href = urls.dataset.studentDetailUrl.replace('__ID__', encodeURIComponent(item.id));
            const nameCell = document.createElement('td');
            nameCell.className = 'px-4 py-3';
            nameCell.append(name, createElement('p', item.gender === 'L' ? 'Laki-laki' : 'Perempuan', 'mt-1 text-xs text-slate-500'));
            const status = document.createElement('td');
            status.className = 'px-4 py-3';
            status.append(createStatusBadge(item.status_category?.name));
            const debt = document.createElement('td');
            debt.className = 'px-4 py-3';
            debt.append(createStatusBadge(item.tunggakan_category?.name));
            row.append(
                nameCell,
                createTableCell(item.nis),
                createTableCell(item.room || '—'),
                status,
                debt,
                createTableCell(item.performa_category?.name || 'Belum ada nilai'),
            );
            return row;
        }));
    }
}
