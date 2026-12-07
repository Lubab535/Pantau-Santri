import { deleteGrade, listGrades } from '../../../api/grades.js';
import { getSavedUser } from '../../../api/client.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeGuruGradeListPage() {
    const form = document.querySelector('[data-grade-filters]');
    const tbody = document.querySelector('[data-grades-body]');
    const formUrl = document.querySelector('[data-grade-form-url]')?.dataset.gradeFormUrl;
    const user = getSavedUser();
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries([...new FormData(form).entries()].filter(([, value]) => value !== ''));
        loadPage(1);
    });
    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-grade-delete]');
        if (!button || !window.confirm('Hapus nilai ini?')) {
            return;
        }
        button.disabled = true;
        try {
            const { message } = await deleteGrade(button.dataset.gradeDelete);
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
            createEmptyRow(tbody, 7, 'Belum ada nilai yang sesuai.');
            return;
        }
        tbody.replaceChildren(...grades.map((grade) => {
            const row = createElement('tr', '', 'text-slate-700');
            const actions = document.createElement('td');
            actions.className = 'whitespace-nowrap px-4 py-3';
            if (Number(grade.teacher_id) === Number(user?.id)) {
                const edit = createElement('a', 'Ubah', 'text-sm font-medium text-emerald-800 hover:underline');
                edit.href = `${formUrl}?id=${encodeURIComponent(grade.id)}`;
                const remove = createElement('button', 'Hapus', 'ml-3 text-sm font-medium text-rose-700 hover:underline');
                remove.type = 'button';
                remove.dataset.gradeDelete = grade.id;
                actions.append(edit, remove);
            } else {
                actions.textContent = '—';
            }
            row.append(
                createTableCell(`${grade.item.name} · ${grade.item.nis}`),
                createTableCell(grade.subject),
                createTableCell(grade.assessment),
                createTableCell(grade.semester),
                createTableCell(grade.score),
                createTableCell(grade.teacher.name),
                actions,
            );
            return row;
        }));
    }
}
