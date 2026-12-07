import { listCategories } from '../../../api/categories.js';
import { createItem, getItem, updateItem, uploadItemPhoto } from '../../../api/items.js';
import { listUsers } from '../../../api/users.js';
import { showToast } from '../../../components/toast.js';

const categoryTypes = {
    status_category_id: 'status_keberadaan',
    tunggakan_category_id: 'tunggakan',
    performa_category_id: 'performa_belajar',
};

export async function initializeAdminStudentFormPage() {
    const form = document.querySelector('[data-student-form]');
    const itemId = document.querySelector('[data-item-id]')?.dataset.itemId;
    const isEdit = form?.dataset.mode === 'edit';

    if (!form) {
        return;
    }

    await loadOptions();
    if (isEdit && itemId) {
        await loadStudent(itemId);
    } else if (new URLSearchParams(window.location.search).has('photo_upload_failed')) {
        showToast('Data santri tersimpan, tetapi foto gagal diunggah. Silakan coba unggah ulang.', 'error');
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const fileInput = document.querySelector('[data-student-photo]');
        const photo = fileInput?.files[0] ?? null;
        const validationError = validatePhoto(photo);
        if (validationError) {
            showToast(validationError, 'error');
            return;
        }

        const submitButton = form.querySelector('[data-save-student]');
        submitButton.disabled = true;
        const payload = buildStudentPayload(new FormData(form));

        try {
            if (isEdit && itemId) {
                const { message } = await updateItem(itemId, payload);
                showToast(message);
                await loadStudent(itemId);
                return;
            }

            const { data, message } = await createItem(payload);
            showToast(message);
            if (photo) {
                try {
                    await uploadItemPhoto(data.item.id, photo);
                } catch (error) {
                    showToast(`Data santri tersimpan, tetapi foto gagal diunggah: ${error.message}`, 'error');
                    window.location.assign(
                        `${form.dataset.editUrl.replace('__ID__', encodeURIComponent(data.item.id))}?photo_upload_failed=1`,
                    );
                    return;
                }
            }
            window.location.assign(form.dataset.listUrl);
        } catch (error) {
            showToast(validationMessage(error), 'error');
        } finally {
            submitButton.disabled = false;
        }
    });

    document.querySelector('[data-photo-form]')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const photoForm = event.currentTarget;
        const file = new FormData(photoForm).get('photo');
        const validationError = validatePhoto(file);
        if (validationError) {
            showToast(validationError, 'error');
            return;
        }
        const button = photoForm.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const { message } = await uploadItemPhoto(itemId, file);
            showToast(message);
            photoForm.reset();
            await loadStudent(itemId);
        } catch (error) {
            showToast(validationMessage(error), 'error');
        } finally {
            button.disabled = false;
        }
    });

    async function loadOptions() {
        try {
            const { data } = await listCategories({ per_page: 100, page: 1 });
            for (const [fieldName, type] of Object.entries(categoryTypes)) {
                const select = form.elements.namedItem(fieldName);
                for (const category of (data.categories ?? []).filter((entry) => entry.type === type)) {
                    select.append(new Option(category.name, category.id));
                }
            }
        } catch (error) {
            showToast(error.message, 'error');
        }

        try {
            const { data } = await listUsers({ role: 'guru', is_active: 1, per_page: 100, page: 1 });
            const select = form.elements.namedItem('pic_id');
            for (const user of data.users ?? []) {
                select.append(new Option(user.name, user.id));
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    async function loadStudent(id) {
        try {
            const { data } = await getItem(id);
            fillStudentForm(form, data.item);
            const token = document.querySelector('[data-student-qr-token]');
            if (token) {
                token.textContent = `Kode QR: ${data.item.qr_code ?? 'tersedia di kartu QR'}`;
            }
            const preview = document.querySelector('[data-student-photo-preview]');
            if (preview) {
                preview.classList.toggle('hidden', !data.item.photo_url);
                if (data.item.photo_url) {
                    preview.src = data.item.photo_url;
                }
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    }
}

function buildStudentPayload(formData) {
    const optionalNumbers = ['pic_id', 'performa_category_id'];
    const optionalText = ['birth_date', 'room', 'parent_phone', 'father_name', 'mother_name', 'address'];
    const payload = Object.fromEntries(formData.entries());
    for (const field of optionalNumbers) {
        payload[field] = payload[field] ? Number(payload[field]) : null;
    }
    for (const field of optionalText) {
        payload[field] = payload[field] || null;
    }
    for (const field of ['status_category_id', 'tunggakan_category_id']) {
        payload[field] = Number(payload[field]);
    }
    payload.is_active = formData.has('is_active');
    delete payload.photo;

    return payload;
}

function fillStudentForm(form, item) {
    for (const field of form.elements) {
        if (!field.name || field.type === 'file') {
            continue;
        }
        if (field.type === 'checkbox') {
            field.checked = Boolean(item.is_active);
        } else if (Object.hasOwn(item, field.name)) {
            const value = item[field.name];
            field.value = value?.id ?? value ?? '';
        }
    }
    for (const [fieldName, relation] of [
        ['status_category_id', 'status_category'],
        ['tunggakan_category_id', 'tunggakan_category'],
        ['performa_category_id', 'performa_category'],
    ]) {
        form.elements.namedItem(fieldName).value = item[relation]?.id ?? '';
    }
}

function validatePhoto(file) {
    if (!file) {
        return null;
    }
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        return 'Foto hanya boleh berformat JPG atau PNG.';
    }
    if (file.size > 2 * 1024 * 1024) {
        return 'Ukuran foto maksimal 2 MB.';
    }

    return null;
}

function validationMessage(error) {
    return Object.values(error.errors ?? {}).flat()[0] ?? error.message;
}
