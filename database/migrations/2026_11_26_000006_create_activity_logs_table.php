<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('aksi', 50);                // login, logout, upload, lihat, unduh, edit, hapus, ...
            $table->string('objek_tipe', 50)->nullable(); // archive, archive_file, folder, user, division
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->string('deskripsi');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent(); // log tidak pernah diubah

            $table->index(['division_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('aksi');
            $table->index(['objek_tipe', 'objek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
