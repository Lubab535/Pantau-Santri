import { register } from '../../api/auth.js';
import { showToast } from '../../components/toast.js';
import { clearFormErrors, showFormErrors } from '../../components/form-errors.js';

export function initializeRegisterPage() {
    const form = document.querySelector('[data-register-form]');
    const roleInput = form?.querySelector('[name="role"]');
    const nisField = form?.querySelector('[data-wali-nis]');

    const updateNisVisibility = () => {
        const isWali = roleInput?.value === 'wali';
        nisField?.classList.toggle('hidden', !isWali);
        nisField?.querySelector('input')?.toggleAttribute('required', isWali);
    };

    roleInput?.addEventListener('change', updateNisVisibility);
    updateNisVisibility();

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        clearFormErrors(form);
        const details = Object.fromEntries(new FormData(form));

        if (details.role !== 'wali') {
            delete details.nis;
        }

        try {
            const result = await register(details);

            if (result.token) {
                window.location.assign(`/dashboard/${encodeURIComponent(result.user.role)}`);
                return;
            }

            showToast('Pendaftaran berhasil. Akun menunggu aktivasi admin sebelum dapat digunakan.');
            form.reset();
            updateNisVisibility();
        } catch (error) {
            if (error.status === 422) {
                showFormErrors(form, error.errors);
            }
            showToast(error.message, 'error');
        } finally {
            submitButton.disabled = false;
        }
    });
}
