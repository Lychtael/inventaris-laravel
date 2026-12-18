<?php

namespace App\Laporan;

use App\Models\Barang;

/**
 * Susunan kolom Kartu Inventaris Barang (KIB) A-F mengikuti format baku
 * Permendagri. Kolom yang datanya belum dicatat di aplikasi (mis. status
 * tanah, tanggal dokumen) tetap ada tetapi kosong, supaya
 * bentuk kartunya sesuai dan bisa dilengkapi manual setelah dicetak.
 */
class KolomKib
{
    /** @return array<int, array<string, mixed>> definisi untuk Tabel::dariKolom() */
    public static function untuk(string $kib): array
    {
        return match ($kib) {
            'A' => self::kibA(),
            'B' => self::kibB(),
            'C' => self::kibC(),
            'D' => self::kibD(),
            'E' => self::kibE(),
            'F' => self::kibF(),
        };
    }

    private static function kibA(): array
    {
        return [
            self::no(),
            self::nama(),
            self::kode(),
            self::register(),
            ['judul' => 'Luas (M2)', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 10],
            self::tahun('Tahun Pengadaan'),
            self::letak(),
            ['grup' => 'Status Tanah', 'judul' => 'Hak', 'nilai' => fn () => null, 'lebar' => 9],
            ['grup' => 'Status Tanah', 'judul' => 'Tanggal Sertifikat', 'nilai' => fn () => null, 'lebar' => 11],
            ['grup' => 'Status Tanah', 'judul' => 'Nomor Sertifikat', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 16],
            ['judul' => 'Penggunaan', 'nilai' => fn () => null, 'lebar' => 14],
            self::asal(),
            self::harga(),
            self::keterangan(),
        ];
    }

    private static function kibB(): array
    {
        return [
            self::no(),
            self::kode(),
            self::nama(),
            self::register(),
            ['judul' => 'Merk / Type', 'nilai' => fn (Barang $b) => $b->merk_type, 'lebar' => 20],
            ['judul' => 'Ukuran / CC', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 9],
            self::bahan(),
            self::tahun('Tahun Pembelian'),
            // Untuk kendaraan, nomor diambil dari data kendaraan; kolom Pabrik tetap
            // memuat nomor_spek untuk aset lain
            ['grup' => 'Nomor', 'judul' => 'Pabrik', 'nilai' => fn (Barang $b) => $b->kendaraan ? null : $b->nomor_spek, 'lebar' => 14],
            ['grup' => 'Nomor', 'judul' => 'Rangka', 'nilai' => fn (Barang $b) => $b->kendaraan?->no_rangka, 'lebar' => 18],
            ['grup' => 'Nomor', 'judul' => 'Mesin', 'nilai' => fn (Barang $b) => $b->kendaraan?->no_mesin, 'lebar' => 14],
            ['grup' => 'Nomor', 'judul' => 'Polisi', 'nilai' => fn (Barang $b) => $b->kendaraan?->no_polisi, 'lebar' => 11],
            ['grup' => 'Nomor', 'judul' => 'BPKB', 'nilai' => fn (Barang $b) => $b->kendaraan?->no_bpkb, 'lebar' => 12],
            self::asal(),
            self::harga(),
            self::keterangan(),
        ];
    }

    private static function kibC(): array
    {
        return [
            self::no(),
            self::nama(),
            self::kode(),
            self::register(),
            ['judul' => 'Kondisi Bangunan (B, KB, RB)', 'nilai' => fn (Barang $b) => PenyusunLaporan::keadaan($b), 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['grup' => 'Konstruksi Bangunan', 'judul' => 'Bertingkat / Tidak', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Konstruksi Bangunan', 'judul' => 'Beton / Tidak', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 10],
            ['judul' => 'Luas Lantai (M2)', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 9],
            self::letak(),
            ['grup' => 'Dokumen Gedung', 'judul' => 'Tanggal', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Dokumen Gedung', 'judul' => 'Nomor', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 14],
            ['judul' => 'Luas (M2)', 'nilai' => fn () => null, 'lebar' => 8],
            ['judul' => 'Status Tanah', 'nilai' => fn () => null, 'lebar' => 10],
            ['judul' => 'Nomor Kode Tanah', 'nilai' => fn () => null, 'lebar' => 14],
            self::asal(),
            self::harga(),
            self::keterangan(),
        ];
    }

    private static function kibD(): array
    {
        return [
            self::no(),
            self::nama(),
            self::kode(),
            self::register(),
            ['judul' => 'Konstruksi', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 11],
            ['judul' => 'Panjang (Km)', 'nilai' => fn () => null, 'lebar' => 8],
            ['judul' => 'Lebar (M)', 'nilai' => fn () => null, 'lebar' => 8],
            ['judul' => 'Luas (M2)', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 9],
            self::letak(),
            ['grup' => 'Dokumen', 'judul' => 'Tanggal', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Dokumen', 'judul' => 'Nomor', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 14],
            ['judul' => 'Status Tanah', 'nilai' => fn () => null, 'lebar' => 10],
            ['judul' => 'Nomor Kode Tanah', 'nilai' => fn () => null, 'lebar' => 14],
            self::asal(),
            self::harga(),
            ['judul' => 'Kondisi (B, KB, RB)', 'nilai' => fn (Barang $b) => PenyusunLaporan::keadaan($b), 'format' => Tabel::TENGAH, 'lebar' => 9],
            self::keterangan(),
        ];
    }

    private static function kibE(): array
    {
        return [
            self::no(),
            self::nama(),
            self::kode(),
            self::register(),
            ['grup' => 'Buku / Perpustakaan', 'judul' => 'Judul / Pencipta', 'nilai' => fn (Barang $b) => $b->merk_type, 'lebar' => 18],
            ['grup' => 'Buku / Perpustakaan', 'judul' => 'Spesifikasi', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 14],
            ['grup' => 'Barang Bercorak Kesenian / Kebudayaan', 'judul' => 'Asal Daerah', 'nilai' => fn () => null, 'lebar' => 11],
            ['grup' => 'Barang Bercorak Kesenian / Kebudayaan', 'judul' => 'Pencipta', 'nilai' => fn () => null, 'lebar' => 11],
            ['grup' => 'Barang Bercorak Kesenian / Kebudayaan', 'judul' => 'Bahan', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 10],
            ['grup' => 'Hewan / Ternak dan Tumbuhan', 'judul' => 'Jenis', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Hewan / Ternak dan Tumbuhan', 'judul' => 'Ukuran', 'nilai' => fn (Barang $b) => $b->ukuran, 'lebar' => 9],
            ['judul' => 'Jumlah', 'nilai' => fn () => 1, 'format' => Tabel::ANGKA, 'lebar' => 7, 'total' => true],
            self::tahun('Tahun Cetak / Pembelian'),
            self::asal(),
            self::harga(),
            self::keterangan(),
        ];
    }

    private static function kibF(): array
    {
        return [
            self::no(),
            self::nama(),
            self::kode(),
            self::register(),
            ['judul' => 'Bangunan (P, SP, D)', 'nilai' => fn () => null, 'lebar' => 9],
            ['grup' => 'Konstruksi Bangunan', 'judul' => 'Bertingkat / Tidak', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Konstruksi Bangunan', 'judul' => 'Beton / Tidak', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 10],
            ['judul' => 'Luas (M2)', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 9],
            self::letak(),
            ['grup' => 'Dokumen', 'judul' => 'Tanggal', 'nilai' => fn () => null, 'lebar' => 10],
            ['grup' => 'Dokumen', 'judul' => 'Nomor', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 14],
            ['judul' => 'Tanggal / Tahun Mulai', 'nilai' => fn (Barang $b) => $b->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Status Tanah', 'nilai' => fn () => null, 'lebar' => 10],
            ['judul' => 'Nomor Kode Tanah', 'nilai' => fn () => null, 'lebar' => 14],
            self::asal(),
            self::harga('Nilai Kontrak (Rp)'),
            self::keterangan(),
        ];
    }

    // ---- Kolom yang dipakai bersama ----

    private static function no(): array
    {
        return ['judul' => 'No', 'nilai' => fn ($b, int $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5];
    }

    private static function nama(): array
    {
        return ['judul' => 'Nama Barang / Jenis Barang', 'nilai' => fn (Barang $b) => $b->nama_barang, 'lebar' => 26];
    }

    private static function kode(): array
    {
        return ['judul' => 'Kode Barang', 'nilai' => fn (Barang $b) => $b->kode_barang, 'lebar' => 20];
    }

    private static function register(): array
    {
        return ['judul' => 'Register', 'nilai' => fn (Barang $b) => $b->register, 'format' => Tabel::TENGAH, 'lebar' => 9];
    }

    private static function tahun(string $judul): array
    {
        return ['judul' => $judul, 'nilai' => fn (Barang $b) => $b->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 9];
    }

    private static function bahan(): array
    {
        return ['judul' => 'Bahan', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 10];
    }

    private static function letak(): array
    {
        return ['judul' => 'Letak / Lokasi Alamat', 'nilai' => fn (Barang $b) => $b->lokasi?->nama_lokasi, 'lebar' => 20];
    }

    private static function asal(): array
    {
        return ['judul' => 'Asal Usul', 'nilai' => fn (Barang $b) => $b->sumber?->nama_sumber, 'lebar' => 12];
    }

    private static function harga(string $judul = 'Harga (Rp)'): array
    {
        return ['judul' => $judul, 'nilai' => fn (Barang $b) => (float) $b->harga, 'format' => Tabel::UANG, 'lebar' => 17, 'total' => true];
    }

    private static function keterangan(): array
    {
        return ['judul' => 'Keterangan', 'nilai' => fn (Barang $b) => $b->keterangan, 'lebar' => 22];
    }
}
