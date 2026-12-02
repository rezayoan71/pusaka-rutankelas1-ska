<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1 superadmin (tanpa divisi)
        User::updateOrCreate(
            ['email' => 'superadmin@arsip.test'],
            [
                'name' => 'Super Admin',
                'password' => 'password', // di-hash otomatis oleh cast. GANTI setelah login pertama!
                'role' => User::ROLE_SUPERADMIN,
                'division_id' => null,
                'is_active' => true,
            ]
        );

        // 1 akun contoh per divisi (divisi bisa punya banyak akun, tambah lewat menu user)
        foreach (Division::all() as $divisi) {
            User::updateOrCreate(
                ['email' => $divisi->slug . '@arsip.test'],
                [
                    'name' => 'Staf ' . $divisi->nama,
                    'password' => 'password',
                    'role' => User::ROLE_USER,
                    'division_id' => $divisi->id,
                    'is_active' => true,
                ]
            );
        }
    }
}
