export function renderTableRows(tbody, rows, columns, emptyMessage = 'Belum ada data.') {
    tbody.replaceChildren();

    if (rows.length === 0) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = columns.length;
        cell.className = 'px-4 py-8 text-center text-sm text-slate-500';
        cell.textContent = emptyMessage;
        row.append(cell);
        tbody.append(row);

        return;
    }

    for (const data of rows) {
        const row = document.createElement('tr');
        row.className = 'text-slate-700';

        for (const column of columns) {
            const cell = document.createElement('td');
            cell.className = 'whitespace-nowrap px-4 py-3';
            cell.textContent = column.value(data) ?? '—';
            row.append(cell);
        }

        tbody.append(row);
    }
}
