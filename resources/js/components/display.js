const statusColors = {
    'Di Dalam': 'border-emerald-200 bg-emerald-50 text-emerald-800',
    Izin: 'border-amber-200 bg-amber-50 text-amber-800',
    'Di Luar': 'border-rose-200 bg-rose-50 text-rose-800',
    Aktif: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Menunggu aktivasi': 'border-amber-200 bg-amber-50 text-amber-800',
    lunas: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    disetujui: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    setuju: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    selesai: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    terlambat: 'border-rose-200 bg-rose-50 text-rose-800',
    ditolak: 'border-rose-200 bg-rose-50 text-rose-800',
    tolak: 'border-rose-200 bg-rose-50 text-rose-800',
    belum_bayar: 'border-amber-200 bg-amber-50 text-amber-800',
    diajukan: 'border-amber-200 bg-amber-50 text-amber-800',
    menunggu: 'border-amber-200 bg-amber-50 text-amber-800',
    berlangsung: 'border-amber-200 bg-amber-50 text-amber-800',
};

const statusLabels = {
    belum_bayar: 'Belum dibayar',
    diajukan: 'Diajukan',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    dibatalkan: 'Dibatalkan',
    berlangsung: 'Berlangsung',
    terlambat: 'Terlambat',
    selesai: 'Selesai',
    menunggu: 'Menunggu',
    setuju: 'Setuju',
    tolak: 'Tolak',
};

export function createElement(tagName, text = '', className = '') {
    const element = document.createElement(tagName);
    element.textContent = text;
    element.className = className;

    return element;
}

export function createStatusBadge(status) {
    return createElement(
        'span',
        statusLabels[status] ?? status ?? '—',
        `inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold ${statusColors[status] ?? 'border-slate-200 bg-slate-50 text-slate-700'}`,
    );
}

export function createEmptyRow(tbody, columnCount, message) {
    const row = document.createElement('tr');
    const cell = createElement('td', message, 'px-4 py-8 text-center text-sm text-slate-500');
    cell.colSpan = columnCount;
    row.append(cell);
    tbody.replaceChildren(row);
}

export function createTableCell(text) {
    return createElement('td', text ?? '—', 'whitespace-nowrap px-4 py-3');
}

export function formatDateTime(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? '—'
        : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

export function formatDate(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(`${value}T00:00:00`);

    return Number.isNaN(date.getTime())
        ? '—'
        : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date);
}

export function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);
}

export function createPagination(container, loadPage) {
    if (!container) {
        return () => {};
    }

    const previous = container.querySelector('[data-page-prev]');
    const next = container.querySelector('[data-page-next]');
    const label = container.querySelector('[data-page-label]');
    let currentPage = 1;
    let lastPage = 1;

    previous?.addEventListener('click', () => {
        if (currentPage > 1) {
            loadPage(currentPage - 1);
        }
    });
    next?.addEventListener('click', () => {
        if (currentPage < lastPage) {
            loadPage(currentPage + 1);
        }
    });

    return (meta = {}) => {
        currentPage = Number(meta.current_page) || 1;
        lastPage = Number(meta.last_page) || 1;
        if (label) {
            label.textContent = `Halaman ${currentPage} dari ${lastPage} · ${meta.total ?? 0} data`;
        }
        if (previous) {
            previous.disabled = currentPage <= 1;
        }
        if (next) {
            next.disabled = currentPage >= lastPage;
        }
    };
}
