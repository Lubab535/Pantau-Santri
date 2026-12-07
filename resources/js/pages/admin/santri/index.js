import { deleteItem, listItems } from '../../../api/items.js';
import { listCategories } from '../../../api/categories.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

const categoryFilters = [
    ['status_category_id', 'status_keberadaan'],
    ['tunggakan_category_id', 'tunggakan'],
    ['performa_category_id', 'performa_belajar'],
];

export function initializeAdminStudentListPage() {
    const form = document.querySelector('[data-student-filters]');
    const tbody = document.querySelector('[data-students-body]');
    const urls = document.querySelector('[data-student-urls]');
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

    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-delete-item]');
        if (!button || !window.confirm(`Hapus data santri ${button.dataset.name}?`)) {
            return;
        }
        button.disabled = true;
        try {
            const { message } = await deleteItem(button.dataset.deleteItem);
            showToast(message);
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
            button.disabled = false;
        }
    });

    loadFilters();
    loadPage(1);

    async function loadFilters() {
        try {
            const { data } = await listCategories({ per_page: 100, page: 1 });
            for (const [fieldName, categoryType] of categoryFilters) {
                const select = form.elements.namedItem(fieldName);
                for (const category of (data.categories ?? []).filter((entry) => entry.type === categoryType)) {
                    select.append(new Option(category.name, category.id));
                }
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    async function loadPage(page) {
        try {
            const { data, meta } = await listItems({ ...filters, page, per_page: 15 });
            renderStudents(data.items ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderStudents(items) {
        if (!tbody) {
            return;
        }
        if (items.length === 0) {
            createEmptyRow(tbody, 7, 'Belum ada data santri yang sesuai.');
            return;
        }

        tbody.replaceChildren(...items.map((item) => {
            const row = createElement('tr', '', 'text-slate-700');
            const identity = createElement('a', item.name, 'font-medium text-emerald-800 hover:underline');
            identity.href = urls.dataset.detailUrl.replace('__ID__', encodeURIComponent(item.id));
            const identityCell = document.createElement('td');
            identityCell.className = 'px-4 py-3';
            identityCell.append(identity, createElement('p', item.gender === 'L' ? 'Laki-laki' : 'Perempuan', 'mt-1 text-xs text-slate-500'));
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(item.status_category?.name));
            const tunggakanCell = document.createElement('td');
            tunggakanCell.className = 'px-4 py-3';
            tunggakanCell.append(createStatusBadge(item.tunggakan_category?.name));
            const actions = document.createElement('td');
            actions.className = 'px-4 py-3';
            actions.append(
                createLink('Ubah', urls.dataset.editUrl.replace('__ID__', encodeURIComponent(item.id))),
                createLink('QR', urls.dataset.qrUrl.replace('__ID__', encodeURIComponent(item.id)), 'ml-3'),
                createLink('Riwayat', urls.dataset.historyUrl.replace('__ID__', encodeURIComponent(item.id)), 'ml-3'),
            );
            const remove = createElement('button', 'Hapus', 'ml-3 whitespace-nowrap text-sm font-medium text-rose-700 hover:underline');
            remove.type = 'button';
            remove.dataset.deleteItem = item.id;
            remove.dataset.name = item.name;
            actions.append(remove);
            row.append(
                identityCell,
                createTableCell(item.nis),
                createTableCell(item.room || '—'),
                statusCell,
                tunggakanCell,
                createTableCell(item.performa_category?.name || 'Belum ada nilai'),
                actions,
            );
            return row;
        }));
    }
}

function createLink(label, href, spacing = '') {
    const link = createElement('a', label, `${spacing} whitespace-nowrap text-sm font-medium text-emerald-800 hover:underline`);
    link.href = href;

    return link;
}
