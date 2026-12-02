<?php

namespace Database\Seeders;

use App\Models\Folder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FolderSeeder extends Seeder
{
    public function run(): void
    {
        $folder = ['Jabatan', 'Kepangkatan', 'Kenaikan Gaji', 'Lain-lain'];

        foreach ($folder as $nama) {
            Folder::updateOrCreate(
                ['slug' => Str::slug($nama)],
                ['nama' => $nama]
            );
        }
    }
}
