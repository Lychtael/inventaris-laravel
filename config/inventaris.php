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
];
