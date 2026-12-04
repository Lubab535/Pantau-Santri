<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = config('pantau.admin.initial_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Atur ADMIN_INITIAL_PASSWORD sebelum menjalankan seeder.');
        }

        $categories = [
            'status_keberadaan' => ['Di Dalam', 'Di Luar', 'Izin'],
            'tunggakan' => ['Lunas', 'Belum Jatuh Tempo', 'Menunggak'],
            'performa_belajar' => ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Pembinaan'],
        ];

        foreach ($categories as $type => $names) {
            foreach ($names as $name) {
                Category::updateOrCreate(
                    ['type' => $type, 'name' => $name],
                    ['description' => null, 'color' => null],
                );
            }
        }

        User::firstOrCreate(
            ['email' => config('pantau.admin.initial_email')],
            [
                'name' => 'Admin Pantau Santri',
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
            ],
        );
    }
}
