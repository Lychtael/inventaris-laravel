<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat mutasi aset: penambahan, penghapusan (dengan SK), reklasifikasi
 * kode barang, dan koreksi nilai. Dasar Laporan Mutasi per periode.
 *
 * Aset lama (sebelum fitur ini) tidak punya catatan penambahan dan dianggap
 * sudah ada sejak awal (masuk saldo awal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->constrained('barang')->cascadeOnDelete();
            $table->string('jenis', 30)->index(); // penambahan | penghapusan | reklasifikasi | koreksi_nilai
            $table->date('tanggal')->index();
            $table->string('nomor_dokumen', 100)->nullable(); // nomor SK / BAST / berita acara
            $table->string('alasan', 100)->nullable();        // khusus penghapusan
            $table->decimal('nilai_lama', 15, 2)->nullable();
            $table->decimal('nilai_baru', 15, 2)->nullable();
            $table->json('data_lama')->nullable();            // reklasifikasi: kode, register, KIB lama
            $table->json('data_baru')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['id_barang', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_barang');
    }
};
