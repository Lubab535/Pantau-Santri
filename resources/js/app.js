import Alpine from 'alpinejs';
import { getToken, request } from './api/client.js';
import { logout } from './api/auth.js';
import { initializeLoginPage } from './pages/auth/login.js';
import { initializeRegisterPage } from './pages/auth/register.js';
import { initializeAdminDashboard } from './pages/admin/dashboard.js';
import { initializeSatpamDashboard } from './pages/satpam/dashboard.js';
import { initializeGuruDashboard } from './pages/guru/dashboard.js';
import { initializeWaliDashboard } from './pages/wali/dashboard.js';
import { initializeSatpamScanPage } from './pages/satpam/scan.js';
import { initializeSatpamStudentCheckPage } from './pages/satpam/cek-santri.js';
import { initializeSatpamAttendancePage } from './pages/satpam/absensi.js';
import { initializeSatpamTransactionListPage } from './pages/satpam/izin/index.js';
import { initializeSatpamTransactionPage } from './pages/satpam/izin/show.js';
import { initializeWaliChildPage } from './pages/wali/anak/show.js';
import { initializeWaliTransactionListPage } from './pages/wali/izin/index.js';
import { initializeWaliTransactionCreatePage } from './pages/wali/izin/create.js';
import { initializeWaliTransactionPage } from './pages/wali/izin/show.js';
import { initializeWaliPaymentPage } from './pages/wali/tagihan/index.js';
import { initializeWaliGradePage } from './pages/wali/nilai/index.js';
import { initializeAdminUsersPage } from './pages/admin/pengguna/index.js';
import { initializeAdminCategoriesPage } from './pages/admin/kategori/index.js';
import { initializeAdminStudentListPage } from './pages/admin/santri/index.js';
import { initializeAdminStudentFormPage } from './pages/admin/santri/form.js';
import { initializeAdminGradePage } from './pages/admin/nilai/index.js';
import { initializeAdminPaymentListPage } from './pages/admin/tagihan/index.js';
import { initializeAdminPaymentFormPage } from './pages/admin/tagihan/form.js';
import { initializeAdminTransactionListPage } from './pages/admin/izin/index.js';
import { initializeAdminTransactionPage } from './pages/admin/izin/show.js';
import { initializeGuruStudentListPage } from './pages/guru/santri/index.js';
import { initializeGuruGradeListPage } from './pages/guru/nilai/index.js';
import { initializeGuruGradeFormPage } from './pages/guru/nilai/form.js';
import { initializeNotificationsPage } from './pages/shared/notifikasi/index.js';
import { initializeSharedStudentHistoryPage } from './pages/shared/riwayat/santri.js';
import { initializeSharedStudentDetailPage } from './pages/shared/santri/detail.js';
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

const rolePages = {
    'satpam.scan.index': initializeSatpamScanPage,
    'satpam.cek-santri.index': initializeSatpamStudentCheckPage,
    'satpam.absensi.index': initializeSatpamAttendancePage,
    'satpam.izin.index': initializeSatpamTransactionListPage,
    'satpam.izin.show': initializeSatpamTransactionPage,
    'wali.anak.show': initializeWaliChildPage,
    'wali.izin.index': initializeWaliTransactionListPage,
    'wali.izin.create': initializeWaliTransactionCreatePage,
    'wali.izin.show': initializeWaliTransactionPage,
    'wali.tagihan.index': initializeWaliPaymentPage,
    'wali.nilai.index': initializeWaliGradePage,
    'admin.pengguna.index': initializeAdminUsersPage,
    'admin.kategori.index': initializeAdminCategoriesPage,
    'admin.santri.index': initializeAdminStudentListPage,
    'admin.santri.create': initializeAdminStudentFormPage,
    'admin.santri.edit': initializeAdminStudentFormPage,
    'admin.nilai.index': initializeAdminGradePage,
    'admin.tagihan.index': initializeAdminPaymentListPage,
    'admin.tagihan.form': initializeAdminPaymentFormPage,
    'admin.izin.index': initializeAdminTransactionListPage,
    'admin.izin.show': initializeAdminTransactionPage,
    'guru.santri.index': initializeGuruStudentListPage,
    'guru.nilai.index': initializeGuruGradeListPage,
    'guru.nilai.form': initializeGuruGradeFormPage,
    'shared.notifikasi.index': initializeNotificationsPage,
    'shared.riwayat.santri': initializeSharedStudentHistoryPage,
    'shared.santri.detail': initializeSharedStudentDetailPage,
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

                if (rolePages[page]) {
                    rolePages[page]();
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
