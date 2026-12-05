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

    public function test_role_page_routes_render_their_stub_views(): void
    {
        $this->get('/admin/santri')->assertOk()->assertSee('Data Santri');
        $this->get('/satpam/scan')->assertOk()->assertSee('Pindai QR Santri');
        $this->get('/guru/nilai')->assertOk()->assertSee('Nilai Santri');
        $this->get('/wali/izin')->assertOk()->assertSee('Ajukan Izin');
        $this->get('/notifikasi')->assertOk()->assertSee('Notifikasi');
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
