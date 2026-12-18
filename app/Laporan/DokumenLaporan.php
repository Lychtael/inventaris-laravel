<?php

namespace App\Laporan;

/**
 * Satu dokumen laporan siap cetak: kop, judul, identitas (SKPD, ruangan, ...),
 * satu atau lebih tabel, dan blok tanda tangan.
 */
class DokumenLaporan
{
    /**
     * @param  array<string, string>  $identitas  label => nilai, mis. ['SKPD' => 'Dinas ...']
     * @param  Tabel[]  $tabel
     * @param  array<int, array{atas: string, jabatan: string, nama: ?string, nip: ?string}>  $tandaTangan
     */
    public function __construct(
        public string $judul,
        public array $identitas = [],
        public array $tabel = [],
        public array $tandaTangan = [],
        public ?string $namaSheet = null,
        public ?string $catatan = null,
    ) {
    }

    public function kop(): string
    {
        return config('inventaris.pemerintah');
    }

    /** Lebar dokumen (jumlah kolom tabel terlebar), untuk kop dan tanda tangan di Excel. */
    public function lebar(): int
    {
        return max(1, ...array_map(fn (Tabel $t) => $t->jumlahKolom(), $this->tabel ?: [new Tabel([], [])]));
    }
}
