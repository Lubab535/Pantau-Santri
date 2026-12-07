import { listGrades, createGrade, updateGrade, deleteGrade } from '../../../api/grades.js';
import { listItems } from '../../../api/items.js';
import { listUsers } from '../../../api/users.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeAdminGradePage() {
    const filtersForm = document.querySelector('[data-grade-filters]');
    const form = document.querySelector('[data-admin-grade-form]');
    const tbody = document.querySelector('[data-grades-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    filtersForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries([...new FormData(filtersForm).entries()].filter(([, value]) => value !== ''));
        loadPage(1);
    });

    document.querySelector('[data-new-grade]')?.addEventListener('click', () => {
        form.reset();
        delete form.dataset.gradeId;
        form.querySelector('[type="submit"]').textContent = 'Simpan nilai';
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'admin-grade-modal' }));
    });
    document.querySelector('[data-close-grade-modal]')?.addEventListener('click', closeModal);

    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-grade-action]');
        if (!button) {
            return;
        }
        const grade = JSON.parse(button.dataset.grade);
        if (button.dataset.gradeAction === 'edit') {
            form.dataset.gradeId = grade.id;
            for (const [key, value] of Object.entries(grade)) {
                const field = form.elements.namedItem(key);
                if (field) {
                    field.value = value ?? '';
                }
            }
            form.querySelector('[type="submit"]').textContent = 'Simpan perubahan';
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'admin-grade-modal' }));
            return;
        }
        if (!window.confirm(`Hapus nilai ${grade.subject} untuk ${grade.item.name}?`)) {
            return;
        }
        button.disabled = true;
        try {
            const { message } = await deleteGrade(grade.id);
            showToast(message);
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
            button.disabled = false;
        }
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        const values = Object.fromEntries(new FormData(form));
        values.item_id = Number(values.item_id);
        values.teacher_id = Number(values.teacher_id);
        values.score = Number(values.score);
        values.notes = values.notes || null;
        if (form.dataset.gradeId) {
            delete values.item_id;
        }
        try {
            const result = form.dataset.gradeId
                ? await updateGrade(form.dataset.gradeId, values)
                : await createGrade(values);
            showToast(result.message);
            closeModal();
            await loadPage(1);
        } catch (error) {
            showToast(validationMessage(error), 'error');
        } finally {
            submit.disabled = false;
        }
    });

    populateSelects();
    loadPage(1);

    async function populateSelects() {
        try {
            const [{ data: itemsData }, { data: usersData }] = await Promise.all([
                listItems({ per_page: 100 }),
                listUsers({ role: 'guru', is_active: 1, per_page: 100 }),
            ]);
            for (const item of itemsData.items ?? []) {
                const option = new Option(`${item.name} · ${item.nis}`, item.id);
                form.elements.namedItem('item_id').append(option.cloneNode(true));
                filtersForm.elements.namedItem('item_id').append(option);
            }
            for (const user of usersData.users ?? []) {
                form.elements.namedItem('teacher_id').append(new Option(user.name, user.id));
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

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
            actions.append(
                actionButton('Ubah', 'edit', grade),
                actionButton('Hapus', 'delete', grade, 'ml-3 text-rose-700'),
            );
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

function actionButton(label, action, grade, className = 'text-emerald-800') {
    const button = createElement('button', label, `text-sm font-medium hover:underline ${className}`);
    button.type = 'button';
    button.dataset.gradeAction = action;
    button.dataset.grade = JSON.stringify(grade);
    return button;
}

function closeModal() {
    const form = document.querySelector('[data-admin-grade-form]');
    form.reset();
    delete form.dataset.gradeId;
    form.querySelector('[type="submit"]').textContent = 'Simpan nilai';
    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'admin-grade-modal' }));
}

function validationMessage(error) {
    return Object.values(error.errors ?? {}).flat()[0] ?? error.message;
}
