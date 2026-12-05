import { listItems } from '../../../api/items.js';
import { createTransaction } from '../../../api/transactions.js';
import { showToast } from '../../../components/toast.js';

export function initializeWaliTransactionCreatePage() {
    const form = document.querySelector('[data-create-transaction]');
    const itemSelect = form?.querySelector('[name="item_id"]');
    const submitButton = form?.querySelector('[type="submit"]');

    if (!form || !itemSelect || !submitButton) {
        return;
    }

    setDateMinimums();
    loadChildren();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(form));
        if (!values.item_id) {
            showToast('Pilih anak yang akan mengajukan izin.', 'error');
            return;
        }

        const leaveDate = new Date(values.leave_date);
        const returnDate = new Date(values.return_date);
        if (Number.isNaN(leaveDate.getTime()) || Number.isNaN(returnDate.getTime())) {
            showToast('Waktu keluar dan kembali wajib diisi dengan benar.', 'error');
            return;
        }
        if (returnDate <= leaveDate) {
            showToast('Waktu kembali harus setelah waktu keluar.', 'error');
            return;
        }

        submitButton.disabled = true;
        try {
            const { data, message } = await createTransaction({
                item_id: Number(values.item_id),
                reason: values.reason.toString().trim(),
                leave_date: leaveDate.toISOString(),
                return_date: returnDate.toISOString(),
            });
            showToast(message);
            window.location.assign(
                form.dataset.detailUrl.replace('__ID__', encodeURIComponent(data.transaction.id)),
            );
        } catch (error) {
            const validationMessage = Object.values(error.errors ?? {}).flat()[0];
            showToast(validationMessage ?? error.message, 'error');
        } finally {
            submitButton.disabled = false;
        }
    });

    async function loadChildren() {
        try {
            const { data } = await listItems({ per_page: 100, page: 1 });
            itemSelect.replaceChildren(new Option('Pilih anak', ''));
            for (const item of data.items ?? []) {
                itemSelect.append(new Option(`${item.name} · ${item.nis}`, item.id));
            }
            if (itemSelect.options.length === 1) {
                itemSelect.replaceChildren(new Option('Belum ada anak terhubung', ''));
                itemSelect.disabled = true;
                submitButton.disabled = true;
            }
        } catch (error) {
            showToast(error.message, 'error');
            itemSelect.replaceChildren(new Option('Data anak gagal dimuat', ''));
            itemSelect.disabled = true;
            submitButton.disabled = true;
        }
    }
}

function setDateMinimums() {
    const now = new Date();
    const localNow = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 16);
    const leaveInput = document.querySelector('[data-leave-date]');
    const returnInput = document.querySelector('[data-return-date]');
    leaveInput.min = localNow;
    returnInput.min = localNow;
    leaveInput.addEventListener('change', () => {
        returnInput.min = leaveInput.value || localNow;
    });
}
