<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data khusus kendaraan (KIB B alat angkutan), relasi 1-1 ke barang.
 * Penanggung jawab kendaraan = pengguna aset (barang.id_pengguna).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kendaraan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->unique()->constrained('barang')->cascadeOnDelete();
            $table->unsignedTinyInteger('jenis_roda')->nullable();
            $table->string('no_polisi', 20)->nullable()->index();
            $table->string('no_polisi_lama', 20)->nullable();
            $table->string('no_rangka', 50)->nullable();
            $table->string('no_mesin', 50)->nullable();
            $table->string('no_bpkb', 50)->nullable();
            $table->string('isi_silinder', 20)->nullable();
            $table->string('warna', 50)->nullable();
            $table->unsignedSmallInteger('tahun_pembuatan')->nullable();
            $table->date('masa_berlaku_stnk')->nullable()->index();
            $table->string('peruntukan', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kendaraan');
    }
};
