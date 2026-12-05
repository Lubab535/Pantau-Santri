export function showToast(message, type = 'success') {
    const alert = document.querySelector('#app-alert');

    if (!alert) {
        return;
    }

    alert.textContent = message;
    alert.className = `mb-5 rounded-xl border px-4 py-3 text-sm ${
        type === 'error'
            ? 'border-rose-200 bg-rose-50 text-rose-800'
            : 'border-emerald-200 bg-emerald-50 text-emerald-800'
    }`;
    alert.classList.remove('hidden');
}

export function clearToast() {
    const alert = document.querySelector('#app-alert');

    if (alert) {
        alert.textContent = '';
        alert.classList.add('hidden');
    }
}
