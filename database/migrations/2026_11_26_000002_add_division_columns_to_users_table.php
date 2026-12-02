<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Null untuk superadmin (tidak terikat divisi)
            $table->foreignId('division_id')
                ->nullable()
                ->after('id')
                ->constrained('divisions')
                ->restrictOnDelete();

            // superadmin | user  (string agar mudah menambah role baru)
            $table->string('role', 30)->default('user')->after('password');
            $table->boolean('is_active')->default(true)->after('role');

            $table->index(['division_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
