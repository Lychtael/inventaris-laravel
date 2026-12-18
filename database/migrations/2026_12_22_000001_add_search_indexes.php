<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk kolom yang sering dicari, difilter, atau diurutkan.
 * (kode_barang + register sudah unik, kib dan id_lokasi sudah ber-index.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->index('nama_barang');
            $table->index('tahun_pembelian');
            $table->index(['id_dinas', 'id_bidang']);
        });

        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->index('dibuat_pada');
            $table->index('tabel');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->index('status_pinjam');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropIndex(['status_pinjam']);
        });

        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropIndex(['tabel']);
            $table->dropIndex(['dibuat_pada']);
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropIndex(['id_dinas', 'id_bidang']);
            $table->dropIndex(['tahun_pembelian']);
            $table->dropIndex(['nama_barang']);
        });
    }
};
