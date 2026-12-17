<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Raka Pratama',
                'email' => 'admin@inventory.test',
                'role' => User::ROLE_ADMIN,
                'department' => 'TI & Sistem Informasi',
                'is_active' => true,
                'password' => 'Password123!',
            ],
            [
                'name' => 'Nadia Kusuma',
                'email' => 'manajer@inventory.test',
                'role' => User::ROLE_MANAJER,
                'department' => 'Manajemen Operasional',
                'is_active' => true,
                'password' => 'Password123!',
            ],
            [
                'name' => 'Bima Santoso',
                'email' => 'gudang@inventory.test',
                'role' => User::ROLE_PETUGAS_GUDANG,
                'department' => 'Gudang Pusat',
                'is_active' => true,
                'password' => 'Password123!',
            ],
            [
                'name' => 'Sinta Maharani',
                'email' => 'pengguna@inventory.test',
                'role' => User::ROLE_PENGGUNA,
                'department' => 'Divisi Umum',
                'is_active' => true,
                'password' => 'Password123!',
            ],
            [
                'name' => 'Dewi Lestari',
                'email' => 'dewi.gudang@inventory.test',
                'role' => User::ROLE_PETUGAS_GUDANG,
                'department' => 'Gudang Timur',
                'is_active' => true,
                'password' => 'Password123!',
            ],
            [
                'name' => 'Bagas Wijaya',
                'email' => 'bagas.nonaktif@inventory.test',
                'role' => User::ROLE_PENGGUNA,
                'department' => 'Pemasaran',
                'is_active' => false,
                'password' => 'Password123!',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'department' => $account['department'],
                    'is_active' => $account['is_active'],
                    'email_verified_at' => now(),
                    'password' => Hash::make($account['password']),
                ]
            );
        }
    }
}
