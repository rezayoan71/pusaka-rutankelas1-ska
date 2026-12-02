<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->foreignId('folder_id')->constrained('folders')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // pengunggah
            $table->string('nama_pegawai');
            $table->string('nama_dokumen');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['division_id', 'folder_id']);
            $table->index('nama_pegawai');
            $table->index('nama_dokumen');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archives');
    }
};
