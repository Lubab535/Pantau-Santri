import { getItem } from '../../../api/items.js';
import { createElement, createStatusBadge } from '../../../components/display.js';
import { showToast } from '../../../components/toast.js';

export function initializeSharedStudentDetailPage() {
    const id = document.querySelector('[data-item-id]')?.dataset.itemId;
    const target = document.querySelector('[data-student-detail]');
    if (!id || !target) {
        return;
    }
    getItem(id).then(({ data }) => renderItem(data.item)).catch((error) => showToast(error.message, 'error'));

    function renderItem(item) {
        const card = createElement('article', '', 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm');
        const content = createElement('div', '', 'grid gap-6 p-5 sm:grid-cols-[160px_1fr]');
        if (item.photo_url) {
            const photo = document.createElement('img');
            photo.src = item.photo_url;
            photo.alt = `Foto ${item.name}`;
            photo.className = 'aspect-square w-full rounded-xl object-cover';
            content.append(photo);
        } else {
            content.append(createElement('div', 'Foto belum tersedia', 'grid aspect-square place-items-center rounded-xl bg-slate-100 p-4 text-center text-sm text-slate-500'));
        }
        const details = createElement('div', '', 'min-w-0');
        const heading = createElement('div', '', 'flex flex-wrap items-start justify-between gap-3');
        heading.append(
            createElement('div', '', ''),
            createStatusBadge(item.status_category?.name),
        );
        heading.firstChild.append(
            createElement('h2', item.name, 'text-xl font-semibold text-slate-900'),
            createElement('p', `NIS ${item.nis} · ${item.gender === 'L' ? 'Laki-laki' : 'Perempuan'}`, 'mt-1 text-sm text-slate-600'),
        );
        const grid = createElement('dl', '', 'mt-5 grid gap-4 sm:grid-cols-2');
        for (const [label, value] of [
            ['Kamar', item.room],
            ['Tanggal lahir', item.birth_date],
            ['Nama ayah', item.father_name],
            ['Nama ibu', item.mother_name],
            ['Telepon wali', item.parent_phone],
            ['Alamat', item.address],
            ['Tunggakan', item.tunggakan_category?.name],
            ['Performa belajar', item.performa_category?.name],
        ]) {
            const term = createElement('div');
            term.append(createElement('dt', label, 'text-xs font-medium uppercase tracking-wide text-slate-500'));
            term.append(createElement('dd', value || '—', 'mt-1 whitespace-pre-wrap text-sm text-slate-800'));
            grid.append(term);
        }
        details.append(heading, grid);
        content.append(details);
        card.append(content);
        target.replaceChildren(card);
    }
}
