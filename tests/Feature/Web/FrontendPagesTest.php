<?php

namespace Tests\Feature\Web;

use Tests\TestCase;

class FrontendPagesTest extends TestCase
{
    public function test_login_and_registration_pages_render_in_indonesian(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk()
            ->assertSee('data-page="auth.login"', false)
            ->assertSee('Masuk untuk melanjutkan ke Pantau Santri.')
            ->assertSee('href="'.route('web.auth.register').'"', false);

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk()
            ->assertSee('data-page="auth.register"', false)
            ->assertSee('NIS digunakan untuk menghubungkan akun dengan data santri.')
            ->assertSee('data-wali-nis', false)
            ->assertSee('href="'.route('web.auth.login').'"', false);
    }

    public function test_role_dashboards_render_the_matching_role_shell(): void
    {
        foreach ([
            '/dashboard/admin' => 'admin',
            '/dashboard/satpam' => 'satpam',
            '/dashboard/guru' => 'guru',
            '/dashboard/wali' => 'wali',
        ] as $uri => $role) {
            $response = $this->get($uri);

            $response->assertOk()
                ->assertSee('data-role="'.$role.'"', false)
                ->assertSee('data-page="dashboard.'.$role.'"', false)
                ->assertSee('data-dashboard-metrics', false)
                ->assertSee('data-auth-logout', false);
        }
    }

    public function test_role_page_routes_render_their_views(): void
    {
        $this->get('/admin/santri')->assertOk()->assertSee('Data Santri');
        $this->get('/satpam/scan')->assertOk()->assertSee('Pindai QR Santri');
        $this->get('/guru/nilai')->assertOk()->assertSee('Nilai Santri');
        $this->get('/wali/izin')->assertOk()->assertSee('Ajukan Izin');
        $this->get('/notifikasi')->assertOk()->assertSee('Notifikasi');
    }

    public function test_satpam_pages_render_camera_search_attendance_and_witness_controls(): void
    {
        $this->get('/satpam/scan')
            ->assertOk()
            ->assertSee('id="qr-reader"', false)
            ->assertSee('data-camera-start', false)
            ->assertSee('data-qr-form', false);

        $this->get('/satpam/cek-santri')
            ->assertOk()
            ->assertSee('data-student-search', false);

        $this->get('/satpam/absensi')
            ->assertOk()
            ->assertSee('data-attendance-filters', false)
            ->assertSee('data-attendances-body', false);

        $this->get('/satpam/izin/1')
            ->assertOk()
            ->assertSee('data-approve-transaction', false)
            ->assertSee('data-reject-form', false);
    }

    public function test_wali_pages_render_child_permission_payment_and_grade_controls(): void
    {
        $this->get('/wali/anak')
            ->assertOk()
            ->assertSee('data-children-list', false);

        $this->get('/wali/izin/create')
            ->assertOk()
            ->assertSee('data-create-transaction', false)
            ->assertSee('name="leave_date"', false)
            ->assertSee('name="return_date"', false);

        $this->get('/wali/izin/1')
            ->assertOk()
            ->assertSee('data-download-document', false)
            ->assertSee('data-cancel-transaction', false);

        $this->get('/wali/tagihan')
            ->assertOk()
            ->assertSee('data-payment-filters', false);

        $this->get('/wali/nilai')
            ->assertOk()
            ->assertSee('data-grade-filters', false);
    }

    public function test_admin_pages_render_management_controls(): void
    {
        $this->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('data-user-filters', false)
            ->assertSee('data-users-body', false);

        $this->get('/admin/kategori')
            ->assertOk()
            ->assertSee('data-category-filters', false)
            ->assertSee('data-categories-body', false);

        $this->get('/admin/santri')
            ->assertOk()
            ->assertSee('data-student-filters', false)
            ->assertSee('data-students-body', false);
        $this->get('/admin/santri/create')->assertOk()->assertSee('data-student-form', false);
        $this->get('/admin/santri/1/edit')->assertOk()->assertSee('data-photo-form', false);
        $this->get('/admin/santri/1/kartu-qr')->assertOk()->assertSee('data-card-qr', false);

        $this->get('/admin/nilai')
            ->assertOk()
            ->assertSee('data-admin-grade-form', false)
            ->assertSee('data-grades-body', false);
        $this->get('/admin/tagihan')
            ->assertOk()
            ->assertSee('data-payment-filters', false)
            ->assertSee('data-payments-body', false);
        $this->get('/admin/tagihan/form')->assertOk()->assertSee('data-payment-form', false);
        $this->get('/admin/izin')
            ->assertOk()
            ->assertSee('data-transactions-body', false);
        $this->get('/admin/izin/1')
            ->assertOk()
            ->assertSee('data-transaction-detail', false)
            ->assertSee('data-approve-transaction', false);
    }

    public function test_guru_and_shared_pages_render_api_driven_controls(): void
    {
        $this->get('/guru/santri')
            ->assertOk()
            ->assertSee('data-student-filters', false)
            ->assertSee('data-students-body', false);

        $this->get('/guru/nilai')
            ->assertOk()
            ->assertSee('data-grade-filters', false)
            ->assertSee('data-grades-body', false);
        $this->get('/guru/nilai/form')
            ->assertOk()
            ->assertSee('data-guru-grade-form', false);

        $this->get('/notifikasi')
            ->assertOk()
            ->assertSee('data-notification-filters', false)
            ->assertSee('data-mark-all-read', false);
        $this->get('/santri/1')
            ->assertOk()
            ->assertSee('data-student-detail', false)
            ->assertSee('data-student-history-link', false);
        $this->get('/riwayat/santri/1')
            ->assertOk()
            ->assertSee('data-history-attendances-body', false)
            ->assertSee('data-history-grades-body', false);
    }

    public function test_error_pages_render_without_the_authenticated_app_shell(): void
    {
        $this->get('/403')
            ->assertOk()
            ->assertSee('Anda tidak memiliki akses ke halaman ini')
            ->assertDontSee('data-auth-logout', false);

        $this->get('/500')->assertServerError()->assertSee('Terjadi kesalahan pada server');
    }
}
