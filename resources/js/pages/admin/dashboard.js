import { get } from '../../api/client.js';
import { showToast } from '../../components/toast.js';

export function initializeAdminDashboard() {
    loadDashboard('Ringkasan Pengurus');
}

async function loadDashboard(title) {
    const target = document.querySelector('[data-dashboard-metrics]');

    if (!target) {
        return;
    }

    try {
        const { data } = await get('/dashboard');
        const labels = {
            active_students: 'Santri aktif',
            pending_users: 'Akun menunggu aktivasi',
            pending_permissions: 'Izin menunggu',
            unpaid_payments: 'Tagihan belum lunas',
            overdue_payments: 'Tagihan terlambat',
        };
        renderMetrics(target, data.dashboard, labels, title);
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function renderMetrics(target, metrics, labels, title) {
    target.replaceChildren();
    const heading = document.createElement('h2');
    heading.className = 'mb-4 text-base font-semibold text-slate-900';
    heading.textContent = title;
    const cards = document.createElement('div');
    cards.className = 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3';

    for (const [key, label] of Object.entries(labels)) {
        const card = document.createElement('article');
        card.className = 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm';
        const cardLabel = document.createElement('p');
        cardLabel.className = 'text-sm text-slate-500';
        cardLabel.textContent = label;
        const value = document.createElement('p');
        value.className = 'mt-2 text-2xl font-bold text-slate-900';
        value.textContent = metrics[key] ?? '—';
        card.append(cardLabel, value);
        cards.append(card);
    }

    target.append(heading, cards);
}
