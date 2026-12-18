<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pendukung cetak label:
 * - dinas.kode_lokasi: nomor kode lokasi SKPD (mis. 12.01.10.01.21.02.01.01)
 *   yang dicetak tersegmen di label dan di kop KIB.
 * - barang.sudah_label / tanggal_label: menggantikan catatan "Sudah Label"
 *   yang sebelumnya hanya tersimpan sebagai teks di keterangan hasil impor.
 */
return new class extends Migration
{
    private const PENANDA_LAMA = '[Status sensus: Sudah Label]';

    public function up(): void
    {
        Schema::table('dinas', function (Blueprint $table) {
            $table->string('kode_lokasi', 50)->nullable()->after('nama_dinas');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->boolean('sudah_label')->default(false)->index();
            $table->date('tanggal_label')->nullable();
        });

        // Pindahkan penanda "Sudah Label" dari keterangan hasil impor ke kolom baru
        DB::table('barang')
            ->where('keterangan', 'like', '%' . self::PENANDA_LAMA . '%')
            ->orderBy('id')
            ->each(function ($barang) {
                $keterangan = trim(str_replace(self::PENANDA_LAMA, '', $barang->keterangan));
                DB::table('barang')->where('id', $barang->id)->update([
                    'sudah_label' => true,
                    'keterangan' => $keterangan === '' ? null : $keterangan,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropIndex(['sudah_label']);
            $table->dropColumn(['sudah_label', 'tanggal_label']);
        });

        Schema::table('dinas', function (Blueprint $table) {
            $table->dropColumn('kode_lokasi');
        });
    }
};
