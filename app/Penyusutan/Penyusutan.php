<?php

namespace App\Penyusutan;

use App\Models\Barang;
use App\Models\MasaManfaat;

/**
 * Penyusutan garis lurus tanpa nilai residu, per tahun:
 *   beban per tahun = nilai perolehan / masa manfaat
 *   tahun perolehan dihitung satu tahun penuh
 *   nilai buku tidak pernah di bawah nol
 *
 * Masa manfaat diambil dari awalan kode barang terpanjang yang cocok di
 * master Masa Manfaat, lalu cadangan per KIB (config inventaris.masa_manfaat_kib).
 */
class Penyusutan
{
    /** @var array<string,int> awalan kode => tahun, urut dari awalan terpanjang */
    private array $daftar;

    public function __construct()
    {
        $this->daftar = MasaManfaat::pluck('tahun', 'kode_awalan')
            ->sortKeysUsing(fn ($a, $b) => strlen($b) <=> strlen($a))
            ->all();
    }

    /** Masa manfaat (tahun) aset; 0 = tidak disusutkan, null = tidak diketahui. */
    public function masaManfaat(Barang $barang): ?int
    {
        $kode = (string) $barang->kode_barang;
        if ($kode !== '') {
            foreach ($this->daftar as $awalan => $tahun) {
                if ($kode === $awalan || str_starts_with($kode, $awalan . '.')) {
                    return $tahun;
                }
            }
        }

        return config('inventaris.masa_manfaat_kib')[$barang->kib] ?? null;
    }

    /**
     * Posisi penyusutan aset per 31 Desember tahun tertentu.
     *
     * @return array{masa: ?int, umur: int, beban: float, akumulasi: float, nilai_buku: float, keterangan: ?string}
     */
    public function hitung(Barang $barang, int $tahun): array
    {
        $nilai = (float) ($barang->harga ?? 0);
        $masa = $this->masaManfaat($barang);
        $perolehan = $barang->tahun_pembelian ? (int) $barang->tahun_pembelian : null;

        $hasil = fn (int $umur, float $beban, float $akumulasi, ?string $ket) => [
            'masa' => $masa, 'umur' => $umur, 'beban' => round($beban, 2),
            'akumulasi' => round($akumulasi, 2), 'nilai_buku' => round($nilai - $akumulasi, 2), 'keterangan' => $ket,
        ];

        if ($masa === null) {
            return $hasil(0, 0, 0, 'Masa manfaat tidak diketahui');
        }
        if ($masa === 0) {
            return $hasil(0, 0, 0, 'Tidak disusutkan');
        }
        if ($perolehan === null) {
            return $hasil(0, 0, 0, 'Tahun perolehan kosong');
        }
        if ($perolehan > $tahun) {
            return $hasil(0, 0, 0, 'Belum diperoleh');
        }

        $umur = $tahun - $perolehan + 1;
        $bebanTahunan = $nilai / $masa;
        $akumulasi = min($nilai, $bebanTahunan * min($umur, $masa));
        $akumulasiLalu = min($nilai, $bebanTahunan * min($umur - 1, $masa));

        return $hasil($umur, $akumulasi - $akumulasiLalu, $akumulasi, $umur >= $masa ? 'Telah habis disusutkan' : null);
    }
}
