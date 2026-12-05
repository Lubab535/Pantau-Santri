import { listGrades } from '../../../api/grades.js';
import {
    createEmptyRow,
    createPagination,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliGradePage() {
    const form = document.querySelector('[data-grade-filters]');
    const tbody = document.querySelector('[data-grades-body]');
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
            const { data, meta } = await listGrades({ ...filters, page, per_page: 15 });
            renderGrades(data.grades ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderGrades(grades) {
        if (!tbody) {
            return;
        }
        if (grades.length === 0) {
            createEmptyRow(tbody, 7, 'Belum ada nilai untuk anak yang terhubung.');
            return;
        }

        const rows = grades.map((grade) => {
            const row = createElement('tr', '', 'text-slate-700');
            row.append(
                createTableCell(`${grade.item.name} · ${grade.item.nis}`),
                createTableCell(grade.subject),
                createTableCell(grade.assessment),
                createTableCell(grade.semester),
                createTableCell(grade.score),
                createTableCell(grade.teacher.name),
                createTableCell(grade.notes || '—'),
            );
            return row;
        });

        tbody.replaceChildren(...rows);
    }
}
