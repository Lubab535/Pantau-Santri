import { login } from '../../api/auth.js';
import { showToast } from '../../components/toast.js';
import { clearFormErrors, showFormErrors } from '../../components/form-errors.js';

export function initializeLoginPage() {
    const form = document.querySelector('[data-login-form]');

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        clearFormErrors(form);

        try {
            const user = await login(Object.fromEntries(new FormData(form)));
            window.location.assign(`/dashboard/${encodeURIComponent(user.role)}`);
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
