<?php

namespace App\Imports;

use App\Models\Barang;
use RuntimeException;

/**
 * Membaca baris mentah sheet "Buku Inventaris" / "BI U Sensus" (format kop
 * Pemda) menjadi data aset yang rapi, tanpa menyentuh database.
 *
 * - Baris header dicari sendiri (baris yang berisi "Kode Barang"), jadi kop
 *   surat di atasnya dan pergeseran kolom antar-sheet tidak jadi masalah.
 * - Kolom dikenali dari judulnya (gabungan judul grup di atasnya, mis.
 *   "JUMLAH" + "Barang"/"Harga").
 * - Baris penomoran kolom (1, 2, 3, ...) dan blok tanda tangan di bawah
 *   ("MENGETAHUI", nama, NIP) dilewati.
 * - Register rentang ("000120 s/d 000127") yang diulang di beberapa baris
 *   dibagi berurutan: baris pertama 000120, baris kedua 000121, dst.
 */
class PembacaBukuInventaris
{
    /**
     * Kata kunci judul kolom, dicek berurutan; satu kolom hanya dipakai sekali.
     * 'jumlah' sengaja setelah 'harga' supaya "JUMLAH Harga" tidak terbaca jumlah.
     */
    private const KOLOM = [
        'kode_barang' => ['kode barang'],
        'register' => ['register'],
        'nama_barang' => ['nama'],
        'merk_type' => ['merk'],
        'nomor_spek' => ['sertifikat', 'pabrik', 'chasis', 'rangka'],
        'bahan' => ['bahan'],
        'asal' => ['asal', 'perolehan'],
        'tahun' => ['tahun'],
        'ukuran' => ['ukuran'],
        'satuan' => ['satuan'],
        'keadaan' => ['keadaan', 'kondisi'],
        'harga' => ['harga'],
        'jumlah' => ['jumlah', 'barang'],
        'keterangan' => ['keterangan'],
        'lokasi' => ['lokasi'],
        'penanggung_jawab' => ['penanggung jawab', 'penanggungjawab'],
        'pengguna' => ['pengguna'],
        'status' => ['status'],
    ];

    private const KOLOM_WAJIB = ['kode_barang', 'nama_barang'];

    /** Peringatan per baris (dilewati atau diragukan), untuk laporan impor. */
    public array $peringatan = [];

    /** Baris ber-register dengan kolom JUMLAH > 1 (dibaca 1 unit per baris). */
    private int $jumlahKelompokDiabaikan = 0;

    /**
     * @param  array<int, array<int, mixed>>  $baris  hasil Worksheet::toArray() (indeks dari 0)
     * @return array<int, array<string, mixed>>  satu elemen per baris aset
     */
    public function baca(array $baris): array
    {
        $this->peringatan = [];
        $this->jumlahKelompokDiabaikan = 0;
        [$barisHeader, $peta] = $this->kenaliHeader($baris);

        $hasil = [];
        $terpakaiRentang = []; // "kode|teks rentang" => unit yang sudah dibagikan

        for ($i = $barisHeader + 1; $i < count($baris); $i++) {
            $sel = fn (string $kunci) => isset($peta[$kunci]) ? ($baris[$i][$peta[$kunci]] ?? null) : null;
            $nomorBaris = $i + 1; // nomor baris seperti di Excel

            if ($this->awalTandaTangan($baris[$i])) {
                break;
            }

            $nama = $this->teks($sel('nama_barang'));
            if ($nama === null || is_numeric($nama)) {
                continue; // baris kosong atau baris penomoran kolom (1, 2, 3, ...)
            }

            $keadaan = $this->teks($sel('keadaan'));
            $asal = $this->teks($sel('asal'));
            if ($keadaan === null || $asal === null) {
                $this->peringatan[] = "Baris {$nomorBaris} ({$nama}) dilewati: kolom keadaan/asal perolehan kosong.";
                continue;
            }

            $kode = Barang::formatKodeBarang($this->teks($sel('kode_barang')));
            $jumlahKolom = max(1, (int) ($this->angka($sel('jumlah')) ?: 1));
            $harga = $this->angka($sel('harga'));
            [$registerAwal, $registerTeks] = $this->susunRegister(
                $this->teks($sel('register')), $kode, $nomorBaris, $terpakaiRentang
            );

            // Baris yang punya register = satu unit, dan kolom Harga = harga unit itu.
            // Di Buku Inventaris, JUMLAH Barang adalah ukuran kelompok yang ditulis
            // di baris pertama kelompok (mis. 4, 1, 1, 1), bukan jumlah unit baris itu.
            // Tanpa register, JUMLAH = banyak unit dan Harga = total semua unit.
            if ($registerAwal !== null || $registerTeks !== null) {
                $jumlah = 1;
                $hargaSatuan = $harga;
                $this->jumlahKelompokDiabaikan += $jumlahKolom > 1 ? 1 : 0;
            } else {
                $jumlah = $jumlahKolom;
                $hargaSatuan = round($harga / $jumlah, 2);
            }

            $hasil[] = [
                'baris' => $nomorBaris,
                'kode_barang' => $kode,
                'register_awal' => $registerAwal,   // int: register unit pertama
                'register_teks' => $registerTeks,   // register non-angka apa adanya
                'nama_barang' => $nama,
                'merk_type' => $this->teks($sel('merk_type')),
                'nomor_spek' => $this->teks($sel('nomor_spek')),
                'bahan' => $this->teks($sel('bahan')),
                'asal' => $asal,
                'tahun_pembelian' => $this->tahun($sel('tahun')),
                'ukuran' => $this->teks($sel('ukuran')),
                'satuan' => $this->teks($sel('satuan')),
                'keadaan' => $keadaan,
                'jumlah' => $jumlah,               // banyak unit yang dibuat dari baris ini
                'harga_satuan' => $hargaSatuan,
                'keterangan' => $this->teks($sel('keterangan')),
                'lokasi' => $this->teks($sel('lokasi')),
                'penanggung_jawab' => $this->teks($sel('penanggung_jawab')),
                'pengguna' => $this->teks($sel('pengguna')),
                'status' => $this->teks($sel('status')),
            ];
        }

        if ($this->jumlahKelompokDiabaikan > 0) {
            $this->peringatan[] = "Info: {$this->jumlahKelompokDiabaikan} baris punya register sendiri tetapi kolom JUMLAH > 1; "
                . 'dibaca sebagai 1 unit per baris (JUMLAH dianggap ukuran kelompok).';
        }

        return $hasil;
    }

    /**
     * Apakah baris ini punya header yang dikenali (untuk memilih sheet otomatis).
     */
    public function punyaHeader(array $baris): bool
    {
        try {
            $this->kenaliHeader($baris);
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /** @return array{0: int, 1: array<string, int>} [indeks baris header, kunci => indeks kolom] */
    private function kenaliHeader(array $baris): array
    {
        foreach (array_slice($baris, 0, 40, true) as $i => $sel) {
            $adaKodeBarang = collect($sel)->contains(fn ($v) => is_string($v) && preg_match('/kode\s*barang/i', $v));
            if (! $adaKodeBarang) {
                continue;
            }

            $peta = [];
            $jumlahKolom = max(count($sel), count($baris[$i - 1] ?? []));
            for ($c = 0; $c < $jumlahKolom; $c++) {
                $judul = $this->judul(($baris[$i - 1][$c] ?? '') . ' ' . ($sel[$c] ?? ''));
                $judulBawah = $this->judul($sel[$c] ?? '');
                if ($judul === '') {
                    continue;
                }

                foreach (self::KOLOM as $kunci => $kataKunci) {
                    if (isset($peta[$kunci])) {
                        continue;
                    }
                    $cocok = collect($kataKunci)->contains(function ($kata) use ($kunci, $judul, $judulBawah) {
                        // "Barang" di bawah grup "JUMLAH" = jumlah unit; selain itu "barang" terlalu umum
                        return $kata === 'barang' ? ($kunci === 'jumlah' && $judulBawah === 'barang') : str_contains($judul, $kata);
                    });
                    if ($cocok) {
                        $peta[$kunci] = $c;
                        break;
                    }
                }
            }

            $kurang = array_diff(self::KOLOM_WAJIB, array_keys($peta));
            if ($kurang === []) {
                return [$i, $peta];
            }
        }

        throw new RuntimeException('Header tabel tidak ditemukan: tidak ada baris berjudul "Kode Barang" dan "Nama / Jenis Barang" di 40 baris pertama sheet.');
    }

    /**
     * @return array{0: ?int, 1: ?string} [register awal (angka), register teks]
     */
    private function susunRegister(?string $register, ?string $kode, int $nomorBaris, array &$terpakai): array
    {
        $register = $register === null ? null : ltrim($register, "'’`");
        if ($register === null || $register === '' || $register === '-') {
            return [null, null];
        }

        $rentang = Barang::parseRentangRegister($register);
        if ($rentang === null) {
            // Rentang terbalik ("000002 s/d 000001") dibaca dari angka terkecil
            if (preg_match('/^(\d+)\s*(?:s\s*\/\s*d|s\.d\.?|sd|sampai|-)\s*(\d+)$/i', $register, $m)) {
                $rentang = [min((int) $m[1], (int) $m[2]), max((int) $m[1], (int) $m[2])];
                $this->peringatan[] = "Baris {$nomorBaris}: rentang register \"{$register}\" terbalik, dibaca sebagai "
                    . Barang::formatRegister((string) $rentang[0]) . ' s/d ' . Barang::formatRegister((string) $rentang[1]) . '.';
            } else {
                return [null, $register];
            }
        }

        [$awal, $akhir] = $rentang;
        if ($awal === $akhir) {
            return [$awal, null];
        }

        // Rentang yang sama diulang di beberapa baris (satu baris = satu unit):
        // baris pertama dapat nomor awal, baris berikutnya nomor selanjutnya.
        $kunci = ($kode ?? '') . '|' . $register;
        $mulai = $awal + ($terpakai[$kunci] ?? 0);
        $terpakai[$kunci] = ($terpakai[$kunci] ?? 0) + 1;

        if ($mulai > $akhir) {
            $this->peringatan[] = "Baris {$nomorBaris}: baris ke-" . ($terpakai[$kunci]) . " melebihi rentang register \"{$register}\".";
        }

        return [$mulai, null];
    }

    private function awalTandaTangan(array $sel): bool
    {
        foreach ($sel as $v) {
            if (is_string($v) && preg_match('/^\s*mengetahui\b/i', $v)) {
                return true;
            }
        }
        return false;
    }

    private function judul($teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(str_replace('-', '', (string) $teks))));
    }

    /** Teks sel; kosong dan "-" jadi null. */
    private function teks($nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }
        if (is_float($nilai) && floor($nilai) == $nilai) {
            $nilai = (int) $nilai; // 1997.0 -> "1997"
        }
        $nilai = trim(preg_replace('/\s+/u', ' ', (string) $nilai));

        return ($nilai === '' || $nilai === '-') ? null : $nilai;
    }

    private function angka($nilai): float
    {
        return \App\Jobs\ProcessAsetImport::parseAngka($nilai);
    }

    /** Tahun dari angka (1997), teks ("1997"), atau serial tanggal Excel. */
    private function tahun($nilai): ?int
    {
        if ($nilai === null || $nilai === '' || $nilai === '-') {
            return null;
        }
        if (is_numeric($nilai) && $nilai > 40000) {
            return (int) \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($nilai)->format('Y');
        }
        $tahun = (int) $nilai;

        return ($tahun >= 1900 && $tahun <= 2100) ? $tahun : null;
    }
}
