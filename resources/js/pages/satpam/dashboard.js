import { get } from '../../api/client.js';
import { showToast } from '../../components/toast.js';

export function initializeSatpamDashboard() {
    loadDashboard();
}

async function loadDashboard() {
    const target = document.querySelector('[data-dashboard-metrics]');

    if (!target) {
        return;
    }

    try {
        const { data } = await get('/dashboard');
        renderMetrics(target, data.dashboard, {
            students_inside: 'Santri di dalam',
            todays_attendances: 'Absensi hari ini',
            pending_witness_decisions: 'Keputusan saksi menunggu',
            approved_permissions: 'Izin disetujui',
        });
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function renderMetrics(target, metrics, labels) {
    target.replaceChildren();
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

    target.append(cards);
}
