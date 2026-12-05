import { get } from '../../api/client.js';
import { showToast } from '../../components/toast.js';

export function initializeWaliDashboard() {
    loadDashboard();
}

async function loadDashboard() {
    const target = document.querySelector('[data-dashboard-metrics]');

    if (!target) {
        return;
    }

    try {
        const { data } = await get('/dashboard');
        renderMetrics(target, data.dashboard);
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function renderMetrics(target, metrics) {
    target.replaceChildren();
    const cards = document.createElement('div');
    cards.className = 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3';

    for (const [label, value] of [
        ['Anak terdaftar', metrics.children_count],
        ['Izin menunggu', metrics.pending_permissions],
        ['Tagihan belum lunas', metrics.unpaid_payments],
    ]) {
        const card = document.createElement('article');
        card.className = 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm';
        const cardLabel = document.createElement('p');
        cardLabel.className = 'text-sm text-slate-500';
        cardLabel.textContent = label;
        const cardValue = document.createElement('p');
        cardValue.className = 'mt-2 text-2xl font-bold text-slate-900';
        cardValue.textContent = value ?? '—';
        card.append(cardLabel, cardValue);
        cards.append(card);
    }

    const children = document.createElement('section');
    children.className = 'mt-6 rounded-xl border border-slate-200 bg-white p-5';
    const heading = document.createElement('h2');
    heading.className = 'font-semibold text-slate-900';
    heading.textContent = 'Anak terhubung';
    const list = document.createElement('ul');
    list.className = 'mt-3 flex flex-col gap-2';

    for (const child of metrics.children ?? []) {
        const entry = document.createElement('li');
        entry.className = 'flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-4 py-3 text-sm';
        const name = document.createElement('span');
        name.className = 'font-medium text-slate-800';
        name.textContent = child.name;
        const status = document.createElement('span');
        status.className = 'text-slate-600';
        status.textContent = child.status;
        entry.append(name, status);
        list.append(entry);
    }

    if (!metrics.children?.length) {
        const empty = document.createElement('li');
        empty.className = 'text-sm text-slate-500';
        empty.textContent = 'Belum ada data anak yang terhubung.';
        list.append(empty);
    }

    children.append(heading, list);
    target.append(cards, children);
}
