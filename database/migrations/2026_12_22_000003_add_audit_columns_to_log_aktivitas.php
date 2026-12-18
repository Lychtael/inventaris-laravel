<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail: record yang diubah, nilai sebelum/sesudah, dan alamat IP.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_record')->nullable()->after('tabel');
            $table->json('nilai_lama')->nullable()->after('keterangan');
            $table->json('nilai_baru')->nullable()->after('nilai_lama');
            $table->string('ip_address', 45)->nullable()->after('nilai_baru');

            $table->index(['tabel', 'id_record']);
        });
    }

    public function down(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropIndex(['tabel', 'id_record']);
            $table->dropColumn(['id_record', 'nilai_lama', 'nilai_baru', 'ip_address']);
        });
    }
};
