import {
    listNotifications,
    markAllNotificationsAsRead,
    markNotificationAsRead,
} from '../../../api/notifications.js';
import { createElement, createPagination, formatDateTime } from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeNotificationsPage() {
    const form = document.querySelector('[data-notification-filters]');
    const list = document.querySelector('[data-notifications-list]');
    const updatePagination = createPagination(document.querySelector('[data-pagination]'), loadPage);
    let filters = {};

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        filters = Object.fromEntries([...new FormData(form).entries()].filter(([, value]) => value !== ''));
        loadPage(1);
    });
    document.querySelector('[data-mark-all-read]')?.addEventListener('click', async (event) => {
        event.currentTarget.disabled = true;
        try {
            const { message } = await markAllNotificationsAsRead();
            showToast(message);
            await loadPage(1);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            event.currentTarget.disabled = false;
        }
    });
    list?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-notification-read]');
        if (!button) {
            return;
        }
        button.disabled = true;
        try {
            const { message } = await markNotificationAsRead(button.dataset.notificationRead);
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
            const { data, meta } = await listNotifications({ ...filters, page, per_page: 15 });
            renderNotifications(data.notifications ?? []);
            updatePagination(meta);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    function renderNotifications(notifications) {
        if (!list) {
            return;
        }
        if (notifications.length === 0) {
            list.replaceChildren(createElement('article', 'Tidak ada notifikasi pada filter ini.', 'rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500'));
            return;
        }
        list.replaceChildren(...notifications.map((notification) => {
            const card = createElement('article', '', `rounded-xl border p-5 ${notification.is_read ? 'border-slate-200 bg-white' : 'border-emerald-200 bg-emerald-50/50'}`);
            const header = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3');
            const content = createElement('div', '', 'min-w-0');
            content.append(
                createElement('h2', notification.title, 'font-semibold text-slate-900'),
                createElement('p', notification.message, 'mt-2 whitespace-pre-wrap text-sm text-slate-700'),
                createElement('p', `${notification.item ? `${notification.item.name} · ${notification.item.nis} · ` : ''}${formatDateTime(notification.created_at)}`, 'mt-3 text-xs text-slate-500'),
            );
            header.append(content);
            if (!notification.is_read) {
                const button = createElement('button', 'Tandai dibaca', 'shrink-0 text-sm font-semibold text-emerald-800 hover:underline');
                button.type = 'button';
                button.dataset.notificationRead = notification.id;
                header.append(button);
            } else {
                header.append(createElement('span', 'Sudah dibaca', 'text-xs font-medium text-slate-500'));
            }
            card.append(header);
            return card;
        }));
    }
}
