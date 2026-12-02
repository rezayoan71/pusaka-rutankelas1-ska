<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archives', function (Blueprint $table) {
            // Nullable agar arsip lama (sebelum ada daftar pegawai) tetap valid.
            // Kolom nama_pegawai tetap dipertahankan sebagai salinan nama untuk tampilan & pencarian.
            $table->foreignId('employee_id')
                ->nullable()
                ->after('folder_id')
                ->constrained('employees')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('archives', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
        });
    }
};
