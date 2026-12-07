import {
    createCategory,
    deleteCategory,
    listCategories,
    updateCategory,
} from '../../../api/categories.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

const typeLabels = {
    status_keberadaan: 'Status keberadaan',
    tunggakan: 'Tunggakan',
    performa_belajar: 'Performa belajar',
};

export function initializeAdminCategoriesPage() {
    const filtersForm = document.querySelector('[data-category-filters]');
    const form = document.querySelector('[data-category-form]');
    const tbody = document.querySelector('[data-categories-body]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    filtersForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries(
            [...new FormData(filtersForm).entries()]
                .map(([key, value]) => [key, value.toString().trim()])
                .filter(([, value]) => value !== ''),
        );
        loadPage(1);
    });

    document.querySelector('[data-new-category]')?.addEventListener('click', () => {
        form.reset();
        delete form.dataset.categoryId;
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'category-modal' }));
    });
    document.querySelector('[data-close-category-modal]')?.addEventListener('click', closeModal);
    tbody?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-category-action]');
        if (!button) {
            return;
        }
        const category = JSON.parse(button.dataset.category);
        if (button.dataset.categoryAction === 'edit') {
            form.dataset.categoryId = category.id;
            for (const [key, value] of Object.entries(category)) {
                const field = form.elements.namedItem(key);
                if (field) {
                    field.value = value ?? '';
                }
            }
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'category-modal' }));
            return;
        }
        if (!window.confirm(`Hapus kategori "${category.name}"?`)) {
            return;
        }

        button.disabled = true;
        try {
            const { message } = await deleteCategory(category.id);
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
        values.description = values.description || null;
        values.color = values.color || null;

        try {
            const result = form.dataset.categoryId
                ? await updateCategory(form.dataset.categoryId, values)
                : await createCategory(values);
            showToast(result.message);
            closeModal();
            await loadPage(1);
        } catch (error) {
            showToast(validationMessage(error), 'error');
        } finally {
            submit.disabled = false;
        }
    });

    loadPage(1);

    async function loadPage(page) {
        try {
            const { data, meta } = await listCategories({ ...filters, page, per_page: 15 });
            renderCategories(data.categories ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderCategories(categories) {
        if (!tbody) {
            return;
        }
        if (categories.length === 0) {
            createEmptyRow(tbody, 5, 'Tidak ada kategori yang sesuai dengan filter.');
            return;
        }
        tbody.replaceChildren(...categories.map((category) => {
            const row = createElement('tr', '', 'text-slate-700');
            const color = createElement('span', category.color || '—', 'inline-flex items-center gap-2 text-sm');
            if (category.color) {
                const swatch = createElement('span', '', 'size-4 rounded-full border border-slate-200');
                swatch.style.backgroundColor = category.color;
                color.prepend(swatch);
            }
            const colorCell = document.createElement('td');
            colorCell.className = 'px-4 py-3';
            colorCell.append(color);
            const actions = document.createElement('td');
            actions.className = 'px-4 py-3';
            actions.append(actionButton('Ubah', 'edit', category), actionButton('Hapus', 'delete', category, 'ml-3 text-rose-700'));
            row.append(
                createTableCell(category.name),
                createTableCell(typeLabels[category.type] ?? category.type),
                createTableCell(category.description || '—'),
                colorCell,
                actions,
            );
            return row;
        }));
    }
}

function actionButton(label, action, category, className = 'text-emerald-800') {
    const button = createElement('button', label, `text-sm font-medium hover:underline ${className}`);
    button.type = 'button';
    button.dataset.categoryAction = action;
    button.dataset.category = JSON.stringify(category);

    return button;
}

function closeModal() {
    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'category-modal' }));
}

function validationMessage(error) {
    return Object.values(error.errors ?? {}).flat()[0] ?? error.message;
}
