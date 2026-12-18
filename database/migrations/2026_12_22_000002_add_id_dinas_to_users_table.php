<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dinas tempat user bertugas. User non-admin yang diberi dinas hanya melihat
 * dan mengelola aset dinas itu; kosong = melihat semua (perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('id_dinas')->nullable()->after('id_peran')->constrained('dinas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_dinas');
        });
    }
};
