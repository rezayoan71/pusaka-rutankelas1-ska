<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = [
            'Pengelolaan', 'Tata Usaha', 'KPR', 'Keuangan', 'Kesehatan',
            'Dapur', 'BKO', 'Bimkeg', 'Bantuan Hukum', 'Administrasi',
        ];

        foreach ($divisi as $nama) {
            Division::updateOrCreate(
                ['slug' => Str::slug($nama)],
                ['nama' => $nama]
            );
        }
    }
}
