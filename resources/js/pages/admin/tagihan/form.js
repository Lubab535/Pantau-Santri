import { createPayment, getPayment, updatePayment } from '../../../api/payments.js';
import { listItems } from '../../../api/items.js';
import { showToast } from '../../../components/toast.js';

export async function initializeAdminPaymentFormPage() {
    const form = document.querySelector('[data-payment-form]');
    const title = document.querySelector('[data-payment-form-title]');
    if (!form) {
        return;
    }
    const paymentId = new URLSearchParams(window.location.search).get('id');
    await populateItems();
    if (paymentId) {
        title.textContent = 'Ubah Tagihan';
        await loadPayment(paymentId);
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        const values = Object.fromEntries(new FormData(form));
        values.amount = Number(values.amount);
        values.note = values.note || null;
        if (paymentId) {
            delete values.item_id;
        } else {
            values.item_id = Number(values.item_id);
        }
        try {
            const result = paymentId ? await updatePayment(paymentId, values) : await createPayment(values);
            showToast(result.message);
            window.location.assign(form.dataset.listUrl);
        } catch (error) {
            showToast(Object.values(error.errors ?? {}).flat()[0] ?? error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });

    async function populateItems() {
        try {
            const { data } = await listItems({ per_page: 100 });
            const select = form.elements.namedItem('item_id');
            select.replaceChildren(new Option('Pilih santri', ''));
            for (const item of data.items ?? []) {
                select.append(new Option(`${item.name} · ${item.nis}`, item.id));
            }
            select.disabled = Boolean(paymentId);
        } catch (error) {
            showToast(error.message, 'error');
        }
    }

    async function loadPayment(id) {
        try {
            const { data } = await getPayment(id);
            const payment = data.payment;
            for (const [key, value] of Object.entries(payment)) {
                const field = form.elements.namedItem(key);
                if (field) {
                    field.value = value ?? '';
                }
            }
            form.elements.namedItem('item_id').value = payment.item.id;
        } catch (error) {
            showToast(error.message, 'error');
        }
    }
}
