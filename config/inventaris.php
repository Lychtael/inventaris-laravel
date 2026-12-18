<?php

/*
 * Identitas yang muncul di kop dan blok tanda tangan laporan resmi.
 * Ubah lewat .env agar tidak perlu menyentuh kode.
 */
return [
    // Baris pertama kop laporan, mis. "PEMERINTAH KABUPATEN BANDUNG"
    'pemerintah' => env('INVENTARIS_PEMERINTAH', 'PEMERINTAH KABUPATEN BANDUNG'),

    // Provinsi pada identitas laporan
    'provinsi' => env('INVENTARIS_PROVINSI', 'JAWA BARAT'),

    // Tempat penandatanganan, mis. "Soreang, 8 Juli 2024"
    'tempat_ttd' => env('INVENTARIS_TEMPAT_TTD', 'Soreang'),

    /*
     * Masa manfaat cadangan per KIB (tahun) untuk aset yang kodenya tidak
     * cocok dengan master Masa Manfaat, mis. kode lama Permendagri 17/2007.
     * 0 = tidak disusutkan.
     */
    'masa_manfaat_kib' => ['A' => 0, 'B' => 5, 'C' => 50, 'D' => 30, 'E' => 0, 'F' => 0],
];
