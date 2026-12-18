<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto aset dan dokumen pendukung (sertifikat, BPKB, STNK, SK, BAST, dll.).
 * Berkas disimpan di disk privat dan hanya diunduh lewat aplikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->constrained('barang')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('nama_asli');
            $table->string('path');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->string('keterangan')->nullable();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['id_barang', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_barang');
    }
};
