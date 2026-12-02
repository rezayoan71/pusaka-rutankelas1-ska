<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('archive_id')->constrained('archives')->cascadeOnDelete();
            $table->string('judul_file');              // mis. "Kenaikan Gaji Tahun 1"
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('path');                    // lokasi di disk (nama UUID)
            $table->string('nama_asli');               // nama file asli saat diunggah
            $table->unsignedInteger('ukuran_kb');
            $table->timestamps();

            $table->index(['archive_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_files');
    }
};
