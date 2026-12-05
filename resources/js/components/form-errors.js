export function clearFormErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach((error) => error.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.setAttribute('aria-invalid', 'false'));
}

export function showFormErrors(form, errors) {
    clearFormErrors(form);

    for (const [name, messages] of Object.entries(errors)) {
        const field = Array.from(form.elements).find((element) => element.name === name);
        const message = Array.isArray(messages) ? messages[0] : messages;

        if (!field || typeof message !== 'string') {
            continue;
        }

        field.setAttribute('aria-invalid', 'true');
        const error = document.createElement('p');
        error.dataset.fieldError = '';
        error.className = 'text-sm text-rose-700';
        error.textContent = message;
        field.closest('div')?.append(error);
    }
}
