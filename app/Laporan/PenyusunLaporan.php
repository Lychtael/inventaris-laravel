<?php

namespace App\Laporan;

use App\Models\Barang;

/**
 * Menyusun laporan resmi dari data aset. Setiap metode mengembalikan
 * daftar DokumenLaporan yang lalu dirender ke HTML (cetak) atau Excel.
 */
class PenyusunLaporan
{
    public const JENIS = [
        'buku-inventaris' => 'Buku Inventaris',
    ];

    public function __construct(private FilterLaporan $filter)
    {
    }

    /** @return DokumenLaporan[] */
    public function susun(string $jenis): array
    {
        return match ($jenis) {
            'buku-inventaris' => [$this->bukuInventaris()],
        };
    }

    /**
     * Buku Inventaris: 15 kolom seperti format di Excel pengurus barang,
     * satu baris per unit, urut kode barang lalu register.
     */
    public function bukuInventaris(): DokumenLaporan
    {
        $barang = $this->filter->queryBarang()
            ->orderByRaw('kode_barang IS NULL')->orderBy('kode_barang')->orderBy('register')->orderBy('id')
            ->get();

        $tabel = Tabel::dariKolom([
            ['grup' => 'NOMOR', 'judul' => 'Urut', 'nilai' => fn ($b, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 6],
            ['grup' => 'NOMOR', 'judul' => 'Kode Barang', 'nilai' => fn ($b) => $b->kode_barang, 'lebar' => 20],
            ['grup' => 'NOMOR', 'judul' => 'Register', 'nilai' => fn ($b) => $b->register, 'format' => Tabel::TENGAH, 'lebar' => 10],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'Nama / Jenis Barang', 'nilai' => fn ($b) => $b->nama_barang, 'lebar' => 28],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'Merk / Type', 'nilai' => fn ($b) => $b->merk_type, 'lebar' => 20],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'No. Sertifikat / No. Pabrik / No. Chasis / No. Mesin', 'nilai' => fn ($b) => $b->nomor_spek, 'lebar' => 18],
            ['judul' => 'Bahan', 'nilai' => fn ($b) => $b->bahan, 'lebar' => 10],
            ['judul' => 'Asal / Cara Perolehan Barang', 'nilai' => fn ($b) => $b->sumber?->nama_sumber, 'lebar' => 13],
            ['judul' => 'Tahun Pembelian', 'nilai' => fn ($b) => $b->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Ukuran Barang / Konstruksi (P, S, D)', 'nilai' => fn ($b) => $b->ukuran, 'lebar' => 11],
            ['judul' => 'Satuan', 'nilai' => fn ($b) => $b->satuan, 'format' => Tabel::TENGAH, 'lebar' => 8],
            ['judul' => 'Keadaan Barang (B / KB / RB)', 'nilai' => fn ($b) => self::keadaan($b), 'format' => Tabel::TENGAH, 'lebar' => 10],
            ['grup' => 'JUMLAH', 'judul' => 'Barang', 'nilai' => fn () => 1, 'format' => Tabel::ANGKA, 'lebar' => 8, 'total' => true],
            ['grup' => 'JUMLAH', 'judul' => 'Harga', 'nilai' => fn ($b) => (float) $b->harga, 'format' => Tabel::UANG, 'lebar' => 17, 'total' => true],
            ['judul' => 'Keterangan', 'nilai' => fn ($b) => $b->keterangan, 'lebar' => 22],
        ], $barang);

        return new DokumenLaporan(
            judul: 'BUKU INVENTARIS',
            identitas: $this->filter->identitas(),
            tabel: [$tabel],
            tandaTangan: $this->filter->tandaTangan(),
            namaSheet: 'Buku Inventaris',
        );
    }

    /** Kode kondisi (B/KB/RB); kondisi tanpa kode ditampilkan dengan namanya. */
    public static function keadaan(Barang $barang): ?string
    {
        return $barang->kondisi?->kode ?: $barang->kondisi?->nama_kondisi;
    }
}
