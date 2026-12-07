import { getItem, getItemQr } from '../../../api/items.js';
import { showToast } from '../../../components/toast.js';

export function initializeAdminStudentQrPage() {
    const id = document.querySelector('[data-item-id]')?.dataset.itemId;
    const printButton = document.querySelector('[data-print-card]');
    printButton?.addEventListener('click', () => window.print());

    if (!id) {
        return;
    }

    Promise.all([getItem(id), getItemQr(id)])
        .then(([{ data: itemData }, { data: qrData }]) => {
            document.querySelector('[data-card-name]').textContent = itemData.item.name;
            document.querySelector('[data-card-nis]').textContent = itemData.item.nis;
            document.querySelector('[data-card-room]').textContent = itemData.item.room || 'Belum ditentukan';
            document.querySelector('[data-card-qr]').src = qrData.image;
        })
        .catch((error) => showToast(error.message, 'error'));
}
