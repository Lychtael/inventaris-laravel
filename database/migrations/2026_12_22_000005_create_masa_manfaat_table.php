<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Masa manfaat aset tetap per awalan kode barang, dasar penyusutan garis lurus.
 *
 * Nilai awal di bawah mengikuti pola umum lampiran Permendagri 1/2019 di
 * tingkat bidang barang dan WAJIB dicocokkan dengan Perkada penyusutan daerah
 * (menu Master Data > Masa Manfaat). 0 tahun = tidak disusutkan.
 */
return new class extends Migration
{
    private const BAWAAN = [
        ['1.3.1', 'Tanah', 0],
        ['1.3.2', 'Peralatan dan Mesin (umum)', 5],
        ['1.3.2.01', 'Alat Besar', 10],
        ['1.3.2.02', 'Alat Angkutan', 7],
        ['1.3.2.03', 'Alat Bengkel dan Alat Ukur', 5],
        ['1.3.2.04', 'Alat Pertanian', 4],
        ['1.3.2.05', 'Alat Kantor dan Rumah Tangga', 5],
        ['1.3.2.06', 'Alat Studio, Komunikasi dan Pemancar', 5],
        ['1.3.2.07', 'Alat Kedokteran dan Kesehatan', 5],
        ['1.3.2.08', 'Alat Laboratorium', 8],
        ['1.3.2.09', 'Alat Persenjataan', 10],
        ['1.3.2.10', 'Komputer', 4],
        ['1.3.2.15', 'Alat Keselamatan Kerja', 5],
        ['1.3.2.16', 'Alat Peraga', 10],
        ['1.3.2.19', 'Peralatan Olahraga', 10],
        ['1.3.3', 'Gedung dan Bangunan (umum)', 50],
        ['1.3.3.01', 'Bangunan Gedung', 50],
        ['1.3.3.02', 'Monumen', 50],
        ['1.3.3.03', 'Bangunan Menara', 40],
        ['1.3.4', 'Jalan, Jaringan dan Irigasi (umum)', 30],
        ['1.3.4.01', 'Jalan dan Jembatan', 10],
        ['1.3.4.02', 'Bangunan Air', 30],
        ['1.3.4.03', 'Instalasi', 30],
        ['1.3.4.04', 'Jaringan', 30],
        ['1.3.5', 'Aset Tetap Lainnya', 0],
        ['1.3.6', 'Konstruksi Dalam Pengerjaan', 0],
    ];

    public function up(): void
    {
        Schema::create('masa_manfaat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_awalan', 50)->unique();
            $table->string('uraian');
            $table->unsignedSmallInteger('tahun'); // 0 = tidak disusutkan
            $table->timestamps();
        });

        $sekarang = now();
        DB::table('masa_manfaat')->insert(array_map(fn ($r) => [
            'kode_awalan' => $r[0], 'uraian' => $r[1], 'tahun' => $r[2],
            'created_at' => $sekarang, 'updated_at' => $sekarang,
        ], self::BAWAAN));
    }

    public function down(): void
    {
        Schema::dropIfExists('masa_manfaat');
    }
};
