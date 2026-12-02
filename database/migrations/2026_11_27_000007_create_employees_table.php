<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->string('nama');
            $table->char('nip', 18)->unique(); // 18 digit angka, unik di seluruh divisi
            $table->timestamps();

            $table->index(['division_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
