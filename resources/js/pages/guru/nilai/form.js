import { getGrade, createGrade, updateGrade } from '../../../api/grades.js';
import { listItems } from '../../../api/items.js';
import { showToast } from '../../../components/toast.js';

export async function initializeGuruGradeFormPage() {
    const form = document.querySelector('[data-guru-grade-form]');
    if (!form) {
        return;
    }
    const gradeId = new URLSearchParams(window.location.search).get('id');
    const title = document.querySelector('[data-grade-form-title]');
    await populateStudents();
    if (gradeId) {
        title.textContent = 'Ubah Nilai';
        await loadGrade(gradeId);
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        const values = Object.fromEntries(new FormData(form));
        values.item_id = Number(values.item_id);
        values.score = Number(values.score);
        values.notes = values.notes || null;
        if (gradeId) {
            delete values.item_id;
        }
        try {
            const result = gradeId ? await updateGrade(gradeId, values) : await createGrade(values);
            showToast(result.message);
            window.location.assign(form.dataset.listUrl);
        } catch (error) {
            showToast(Object.values(error.errors ?? {}).flat()[0] ?? error.message, 'error');
        } finally {
            submit.disabled = false;
        }
    });

    async function populateStudents() {
        try {
            const { data } = await listItems({ per_page: 100 });
            const select = form.elements.namedItem('item_id');
            select.replaceChildren(new Option('Pilih santri', ''));
            for (const item of data.items ?? []) {
                select.append(new Option(`${item.name} · ${item.nis}`, item.id));
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    async function loadGrade(id) {
        try {
            const { data } = await getGrade(id);
            for (const [key, value] of Object.entries(data.grade)) {
                const field = form.elements.namedItem(key);
                if (field) {
                    field.value = value ?? '';
                }
            }
            form.elements.namedItem('item_id').value = data.grade.item.id;
        } catch (error) {
            showToast(error.message, 'error');
        }
    }
}
