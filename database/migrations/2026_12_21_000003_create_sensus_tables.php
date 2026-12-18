<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sensus / inventarisasi fisik: satu sesi punya cakupan (dinas/bidang/lokasi),
 * dan satu baris hasil per aset yang dicek.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensus', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 20)->default('berjalan')->index(); // berjalan | selesai
            $table->foreignId('id_dinas')->nullable()->constrained('dinas')->nullOnDelete();
            $table->foreignId('id_bidang')->nullable()->constrained('bidang')->nullOnDelete();
            $table->foreignId('id_lokasi')->nullable()->constrained('lokasi')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diterapkan_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('sensus_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_sensus')->constrained('sensus')->cascadeOnDelete();
            $table->foreignId('id_barang')->constrained('barang')->cascadeOnDelete();
            $table->string('hasil', 20); // ditemukan | tidak_ditemukan
            // Kondisi dan lokasi menurut buku saat dicek, agar selisihnya tetap
            // terbaca di berita acara walau hasilnya sudah diterapkan ke aset
            $table->foreignId('id_kondisi_buku')->nullable()->constrained('kondisi')->nullOnDelete();
            $table->foreignId('id_lokasi_buku')->nullable()->constrained('lokasi')->nullOnDelete();
            $table->foreignId('id_kondisi')->nullable()->constrained('kondisi')->nullOnDelete();
            $table->foreignId('id_lokasi')->nullable()->constrained('lokasi')->nullOnDelete();
            $table->boolean('label_terpasang')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dicek_pada')->nullable();
            $table->timestamps();

            $table->unique(['id_sensus', 'id_barang']);
            $table->index(['id_sensus', 'hasil']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensus_detail');
        Schema::dropIfExists('sensus');
    }
};
