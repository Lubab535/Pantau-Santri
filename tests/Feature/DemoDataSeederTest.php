<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use App\Services\GradeService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_expected_idempotent_demo_data(): void
    {
        config(['pantau.admin.initial_password' => 'InitialAdminPassword123!']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 23);
        $this->assertSame(4, User::query()->where('role', 'admin')->count());
        $this->assertSame(12, User::query()->where('role', 'wali')->count());
        $this->assertSame(2, User::query()->where('role', 'satpam')->count());
        $this->assertSame(5, User::query()->where('role', 'guru')->count());
        $this->assertDatabaseCount('items', 20);
        $this->assertSame(20, Item::query()->whereHas('wali', fn ($query) => $query->where('role', 'wali'))->count());
        $this->assertSame(
            'Cukup',
            Item::query()->where('nis', 'DEMO-000001')->firstOrFail()->performaCategory->name,
        );
        $this->assertDatabaseCount('transactions', 8);
        $this->assertDatabaseCount('transaction_details', 16);
        $this->assertDatabaseCount('grades', 60);
        $this->assertTrue(Hash::check(
            'password',
            User::query()->where('email', 'demo.wali.01@pantausantri.test')->firstOrFail()->password,
        ));
    }

    public function test_demo_seeder_does_not_run_outside_local_or_testing(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            app(DemoDataSeeder::class)->run(app(GradeService::class));
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Data dummy hanya boleh dibuat pada environment local atau testing.',
                $exception->getMessage(),
            );
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('items', 0);

            return;
        }

        $this->fail('Seeder data dummy seharusnya menolak environment production.');
    }
}
