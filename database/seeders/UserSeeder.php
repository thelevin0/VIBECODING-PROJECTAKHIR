<?php

namespace Database\Seeders;

use App\Models\ServiceUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Tiga akun contoh: admin, petugas, dan user biasa.
     */
    public function run(): void
    {
        $password = env('SEED_PASSWORD', 'password');
        $itUnit = ServiceUnit::where('name', 'Sistem Informasi / IT')->firstOrFail();

        $accounts = [
            [
                'name' => 'Administrator',
                'email' => 'admin@example.com',
                'role' => 'admin',
                'service_unit_id' => null,
                'phone' => null,
            ],
            [
                'name' => 'Petugas IT',
                'email' => 'petugas@example.com',
                'role' => 'staff',
                'service_unit_id' => $itUnit->id,
                'phone' => '0812-0000-0002',
            ],
            [
                'name' => 'Mahasiswa Contoh',
                'email' => 'user@example.com',
                'role' => 'user',
                'service_unit_id' => null,
                'phone' => '0812-0000-0003',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                array_merge($account, [
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ])
            );
        }
    }
}
