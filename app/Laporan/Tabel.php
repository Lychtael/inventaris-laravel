<?php

namespace App\Laporan;

/**
 * Satu tabel di dalam laporan: header bertingkat, baris data, dan baris total.
 * Dipakai bersama oleh tampilan cetak (HTML) dan ekspor Excel.
 */
class Tabel
{
    /** Format kolom yang dikenali renderer. */
    public const TEKS = 'teks';
    public const TENGAH = 'tengah';
    public const ANGKA = 'angka';
    public const UANG = 'uang';

    /**
     * @param  array<int, array<int, array{teks: string, colspan: int, rowspan: int}>>  $header
     * @param  array<int, array{format: string, lebar: int}>  $kolom
     * @param  array<int, array<int, mixed>>  $baris
     * @param  array<int, mixed>|null  $total  baris total selebar tabel; sel null di depan label digabung
     */
    public function __construct(
        public array $header,
        public array $kolom,
        public array $baris = [],
        public ?array $total = null,
        public ?string $judul = null,
        public bool $nomorKolom = true,
    ) {
    }

    /**
     * Susun tabel dari definisi kolom.
     *
     * Definisi kolom: ['judul' => 'Register', 'grup' => 'NOMOR' (opsional),
     *   'nilai' => fn ($item, int $no) => ..., 'format' => Tabel::TENGAH,
     *   'lebar' => 10, 'total' => true (opsional: dijumlahkan di baris total)]
     * Kolom berurutan dengan 'grup' yang sama digabung di baris header atas.
     */
    public static function dariKolom(array $definisi, iterable $data, ?string $judul = null, string $labelTotal = 'JUMLAH'): self
    {
        $adaGrup = collect($definisi)->contains(fn ($k) => ! empty($k['grup']));

        // Header
        $atas = [];
        $bawah = [];
        foreach ($definisi as $i => $k) {
            $grup = $k['grup'] ?? null;
            if (! $adaGrup || $grup === null) {
                $atas[] = self::sel($k['judul'], 1, $adaGrup ? 2 : 1);
                continue;
            }
            $bawah[] = self::sel($k['judul']);
            if ($i > 0 && ($definisi[$i - 1]['grup'] ?? null) === $grup) {
                $atas[array_key_last($atas)]['colspan']++;
            } else {
                $atas[] = self::sel($grup);
            }
        }
        $header = $adaGrup ? [$atas, $bawah] : [$atas];

        // Baris dan total
        $baris = [];
        $jumlah = array_fill(0, count($definisi), null);
        $adaTotal = false;
        $no = 0;
        foreach ($data as $item) {
            $no++;
            $sel = [];
            foreach ($definisi as $i => $k) {
                $nilai = ($k['nilai'])($item, $no);
                $sel[] = $nilai;
                if (! empty($k['total'])) {
                    $adaTotal = true;
                    $jumlah[$i] = ($jumlah[$i] ?? 0) + (float) $nilai;
                }
            }
            $baris[] = $sel;
        }

        $total = null;
        if ($adaTotal) {
            $total = $jumlah;
            $total[0] = $labelTotal;
        }

        $kolom = array_map(fn ($k) => ['format' => $k['format'] ?? self::TEKS, 'lebar' => $k['lebar'] ?? 12], $definisi);

        return new self($header, $kolom, $baris, $total, $judul);
    }

    /** @return array{teks: string, colspan: int, rowspan: int} */
    public static function sel(string $teks, int $colspan = 1, int $rowspan = 1): array
    {
        return ['teks' => $teks, 'colspan' => $colspan, 'rowspan' => $rowspan];
    }

    public function jumlahKolom(): int
    {
        return count($this->kolom);
    }

    /**
     * Berapa sel di awal baris total yang digabung untuk label
     * (label + sel kosong sesudahnya sampai kolom angka pertama).
     */
    public function lebarLabelTotal(): int
    {
        if ($this->total === null) {
            return 0;
        }
        $n = 1;
        while ($n < count($this->total) && $this->total[$n] === null) {
            $n++;
        }

        return $n;
    }
}
