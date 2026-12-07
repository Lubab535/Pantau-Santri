import { activateUser, deleteUser, listUsers, updateUser } from '../../../api/users.js';
import {
    createElement,
    createEmptyRow,
    createPagination,
    createStatusBadge,
    createTableCell,
} from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

const roleLabels = {
    admin: 'Pengurus',
    satpam: 'Satpam',
    guru: 'Guru',
    wali: 'Wali',
};

export function initializeAdminUsersPage() {
    const form = document.querySelector('[data-user-filters]');
    const tbody = document.querySelector('[data-users-body]');
    const editForm = document.querySelector('[data-user-edit-form]');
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
        const button = event.target.closest('[data-user-action]');
        if (!button) {
            return;
        }

        const user = JSON.parse(button.dataset.user);
        if (button.dataset.userAction === 'edit') {
            openEditForm(user);
            return;
        }

        button.disabled = true;
        try {
            if (button.dataset.userAction === 'activate') {
                const { message } = await activateUser(user.id);
                showToast(message);
            } else if (button.dataset.userAction === 'delete') {
                if (!window.confirm(`Hapus akun ${user.name}?`)) {
                    button.disabled = false;
                    return;
                }
                const { message } = await deleteUser(user.id);
                showToast(message);
            }
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
            button.disabled = false;
        }
    });

    editForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitButton = editForm.querySelector('[type="submit"]');
        submitButton.disabled = true;
        try {
            const { message } = await updateUser(editForm.dataset.userId, Object.fromEntries(new FormData(editForm)));
            showToast(message);
            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'user-edit-modal' }));
            await loadPage(1);
        } catch (error) {
            showToast(validationMessage(error), 'error');
        } finally {
            submitButton.disabled = false;
        }
    });

    document.querySelector('[data-close-user-modal]')?.addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'user-edit-modal' }));
    });

    loadPage(1);

    async function loadPage(page) {
        try {
            const { data, meta } = await listUsers({ ...filters, page, per_page: 15 });
            renderUsers(data.users ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function openEditForm(user) {
        editForm.dataset.userId = user.id;
        for (const [key, value] of Object.entries(user)) {
            const field = editForm.elements.namedItem(key);
            if (field) {
                field.value = value ?? '';
            }
        }
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'user-edit-modal' }));
    }

    function renderUsers(users) {
        if (!tbody) {
            return;
        }
        if (users.length === 0) {
            createEmptyRow(tbody, 6, 'Tidak ada pengguna yang sesuai dengan filter.');
            return;
        }

        const rows = users.map((user) => {
            const row = createElement('tr', '', 'text-slate-700');
            const statusCell = document.createElement('td');
            statusCell.className = 'px-4 py-3';
            statusCell.append(createStatusBadge(user.is_active ? 'Aktif' : 'Menunggu aktivasi'));
            const actions = document.createElement('td');
            actions.className = 'px-4 py-3';
            actions.append(actionButton('Ubah', 'edit', user));
            if (!user.is_active) {
                actions.append(actionButton('Aktifkan', 'activate', user, 'ml-2 text-emerald-800'));
            }
            actions.append(actionButton('Hapus', 'delete', user, 'ml-2 text-rose-700'));
            row.append(
                createTableCell(user.name),
                createTableCell(user.email),
                createTableCell(user.phone || '—'),
                createTableCell(roleLabels[user.role] ?? user.role),
                statusCell,
                actions,
            );
            return row;
        });
        tbody.replaceChildren(...rows);
    }
}

function actionButton(label, action, user, className = 'text-emerald-800') {
    const button = createElement('button', label, `whitespace-nowrap text-sm font-medium hover:underline ${className}`);
    button.type = 'button';
    button.dataset.userAction = action;
    button.dataset.user = JSON.stringify(user);

    return button;
}

function validationMessage(error) {
    return Object.values(error.errors ?? {}).flat()[0] ?? error.message;
}
