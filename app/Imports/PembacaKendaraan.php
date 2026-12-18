<?php

namespace App\Imports;

use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Membaca sheet "Daftar Penanggung Jawab Kendaraan" (lampiran SK) menjadi
 * data kendaraan, tanpa menyentuh database.
 *
 * - Header dicari dari baris yang memuat "No Polisi"; judul grup di baris
 *   atasnya (NO, PENANGGUNGJAWAB, JABATAN) ikut dikenali.
 * - Baris "RODA 4 (EMPAT)" / "RODA 2 (DUA)" menentukan jenis roda baris di bawahnya.
 * - Masa berlaku STNK boleh berupa tanggal Excel atau teks "08 Mei 2023".
 */
class PembacaKendaraan
{
    /** Urutan penting: "no polisi lama" dicek sebelum "no polisi". */
    private const KOLOM = [
        'penanggung_jawab' => ['penanggung'],
        'jabatan' => ['jabatan'],
        'merk_type' => ['merk', 'type'],
        'no_polisi_lama' => ['polisi lama'],
        'no_polisi' => ['polisi'],
        'tahun_pembuatan' => ['tahun'],
        'warna' => ['warna'],
        'isi_silinder' => ['silinder'],
        'no_rangka' => ['rangka'],
        'no_mesin' => ['mesin'],
        'no_bpkb' => ['bpkb'],
        'masa_berlaku_stnk' => ['stnk'],
        'peruntukan' => ['keterangan'],
    ];

    private const BULAN = [
        'januari' => 1, 'februari' => 2, 'pebruari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
        'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'nopember' => 11, 'november' => 11, 'desember' => 12,
    ];

    public array $peringatan = [];

    /**
     * @param  array<int, array<int, mixed>>  $baris  hasil Worksheet::toArray() (indeks dari 0)
     * @return array<int, array<string, mixed>>
     */
    public function baca(array $baris): array
    {
        $this->peringatan = [];
        [$barisHeader, $peta] = $this->kenaliHeader($baris);

        $hasil = [];
        $roda = null;
        for ($i = 0; $i < count($baris); $i++) {
            if ($i <= $barisHeader) {
                // Judul grup pertama ("RODA 4 (EMPAT)") biasanya ada di atas header
                $pertama = $this->teks(collect($baris[$i])->first(fn ($v) => $this->teks($v) !== null));
                if ($pertama !== null && preg_match('/^roda\s*(\d+)/i', $pertama, $m)) {
                    $roda = (int) $m[1];
                }
                continue;
            }

            $sel = fn (string $k) => isset($peta[$k]) ? $this->teks($baris[$i][$peta[$k]] ?? null) : null;

            $pertama = $this->teks(collect($baris[$i])->first(fn ($v) => $this->teks($v) !== null));
            if ($pertama !== null && preg_match('/^roda\s*(\d+)/i', $pertama, $m)) {
                $roda = (int) $m[1];
                continue;
            }

            if ($sel('no_polisi') === null && $sel('no_rangka') === null && $sel('no_mesin') === null) {
                continue;
            }

            $nomorBaris = $i + 1;
            $hasil[] = [
                'baris' => $nomorBaris,
                'jenis_roda' => $roda,
                'penanggung_jawab' => $sel('penanggung_jawab'),
                'jabatan' => $sel('jabatan'),
                'nip' => $this->cariNip($baris[$i], $peta),
                'merk_type' => $sel('merk_type'),
                'no_polisi' => $sel('no_polisi'),
                'no_polisi_lama' => $sel('no_polisi_lama'),
                'tahun_pembuatan' => ($t = (int) $sel('tahun_pembuatan')) >= 1900 && $t <= 2100 ? $t : null,
                'warna' => $sel('warna'),
                'isi_silinder' => $sel('isi_silinder'),
                'no_rangka' => $sel('no_rangka'),
                'no_mesin' => $sel('no_mesin'),
                'no_bpkb' => $sel('no_bpkb'),
                'masa_berlaku_stnk' => $this->tanggal($baris[$i][$peta['masa_berlaku_stnk'] ?? -1] ?? null, $nomorBaris),
                'peruntukan' => $sel('peruntukan'),
            ];
        }

        return $hasil;
    }

    private function kenaliHeader(array $baris): array
    {
        foreach (array_slice($baris, 0, 30, true) as $i => $sel) {
            $adaPolisi = collect($sel)->contains(fn ($v) => is_string($v) && preg_match('/no\.?\s*polisi/i', $v) && ! preg_match('/lama/i', $v));
            if (! $adaPolisi) {
                continue;
            }

            $peta = [];
            $lebar = max(count($sel), count($baris[$i - 1] ?? []));
            for ($c = 0; $c < $lebar; $c++) {
                $bawah = $this->judul($sel[$c] ?? '');
                // Kolom tanpa judul di baris header memakai judul baris atasnya (NO, PENANGGUNGJAWAB, JABATAN)
                $judul = $bawah !== '' ? $bawah : $this->judul($baris[$i - 1][$c] ?? '');
                if ($judul === '') {
                    continue;
                }
                foreach (self::KOLOM as $kunci => $kata) {
                    if (! isset($peta[$kunci]) && collect($kata)->contains(fn ($k) => str_contains($judul, $k))) {
                        $peta[$kunci] = $c;
                        break;
                    }
                }
            }

            return [$i, $peta];
        }

        throw new RuntimeException('Header tabel kendaraan tidak ditemukan: tidak ada kolom "No Polisi" di 30 baris pertama.');
    }

    /** NIP 18 digit di kolom tanpa judul (catatan di luar tabel). */
    private function cariNip(array $sel, array $peta): ?string
    {
        foreach ($sel as $c => $v) {
            if (in_array($c, $peta, true) || ! is_string($v)) {
                continue;
            }
            $angka = preg_replace('/\s+/', '', $v);
            if (preg_match('/^\d{18}$/', $angka)) {
                return $angka;
            }
        }

        return null;
    }

    private function tanggal($nilai, int $nomorBaris): ?string
    {
        if ($nilai === null || $nilai === '' || $nilai === '-') {
            return null;
        }
        if (is_numeric($nilai)) {
            return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $nilai))->toDateString();
        }

        $teks = mb_strtolower(trim((string) $nilai));
        if (preg_match('/^(\d{1,2})\s+([a-z]+)\s+(\d{4})$/', $teks, $m) && isset(self::BULAN[$m[2]])) {
            return sprintf('%04d-%02d-%02d', $m[3], self::BULAN[$m[2]], $m[1]);
        }
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $teks, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        $this->peringatan[] = "Baris {$nomorBaris}: masa berlaku STNK \"{$nilai}\" tidak dikenali, dikosongkan.";

        return null;
    }

    private function judul($teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) $teks)));
    }

    private function teks($nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }
        if (is_float($nilai) && floor($nilai) == $nilai) {
            $nilai = (int) $nilai;
        }
        $nilai = trim(preg_replace('/\s+/u', ' ', (string) $nilai));

        return ($nilai === '' || $nilai === '-') ? null : $nilai;
    }
}
