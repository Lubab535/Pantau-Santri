import Alpine from 'alpinejs';
import { getToken, request } from './api/client.js';
import { logout } from './api/auth.js';
import { initializeLoginPage } from './pages/auth/login.js';
import { initializeRegisterPage } from './pages/auth/register.js';
import { initializeAdminDashboard } from './pages/admin/dashboard.js';
import { initializeSatpamDashboard } from './pages/satpam/dashboard.js';
import { initializeGuruDashboard } from './pages/guru/dashboard.js';
import { initializeWaliDashboard } from './pages/wali/dashboard.js';
import { showToast } from './components/toast.js';

window.Alpine = Alpine;
Alpine.start();

const page = document.body.dataset.page;
const role = document.body.dataset.role;

const roleDashboards = {
    admin: initializeAdminDashboard,
    satpam: initializeSatpamDashboard,
    guru: initializeGuruDashboard,
    wali: initializeWaliDashboard,
};

const authPages = {
    'auth.login': initializeLoginPage,
    'auth.register': initializeRegisterPage,
};

if (authPages[page]) {
    authPages[page]();
} else if (!page?.startsWith('errors.')) {
    if (getToken()) {
        request('/auth/me')
            .then(({ data }) => {
                if (role && data.user.role !== role) {
                    window.location.assign('/403');

                    return;
                }

                if (Object.hasOwn(roleDashboards, data.user.role) && page === `dashboard.${data.user.role}`) {
                    roleDashboards[data.user.role]();
                }
            })
            .catch((error) => {
                if (error.status !== 401 && error.status !== 403) {
                    showToast(error.message, 'error');
                }
            });
    } else {
        window.location.assign('/login');
    }
}

document.querySelector('[data-auth-logout]')?.addEventListener('click', async () => {
    try {
        await logout();
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message, 'error');
            return;
        }
    }

    window.location.assign('/login');
});
