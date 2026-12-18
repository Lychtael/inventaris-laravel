<?php

namespace App\Laporan;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menulis DokumenLaporan ke file .xlsx dengan tata letak yang sama seperti
 * versi cetak: kop, judul, identitas, header bertingkat, total, tanda tangan.
 * Satu dokumen = satu sheet (KIR semua ruangan jadi beberapa sheet).
 */
class EksporExcel
{
    private const FORMAT_UANG = '#,##0.00';
    private const FORMAT_ANGKA = '#,##0';

    /**
     * @param  DokumenLaporan[]  $dokumen
     */
    public static function unduh(array $dokumen, string $namaFile, string $kertas = 'F4'): StreamedResponse
    {
        $buku = new Spreadsheet();
        $buku->removeSheetByIndex(0);
        $namaTerpakai = [];

        foreach ($dokumen as $dok) {
            $sheet = $buku->createSheet();
            $sheet->setTitle(self::namaSheetUnik($dok->namaSheet ?? $dok->judul, $namaTerpakai));
            (new self())->tulis($sheet, $dok, $kertas);
        }

        if ($buku->getSheetCount() === 0) {
            $buku->createSheet()->setTitle('Laporan');
        }
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $namaFile . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function tulis(Worksheet $sheet, DokumenLaporan $dok, string $kertas): void
    {
        $lebar = $dok->lebar();
        $kolomAkhir = Coordinate::stringFromColumnIndex($lebar);
        $r = 1;

        // Kop dan judul
        foreach ([$dok->kop(), $dok->judul] as $i => $teks) {
            $sheet->setCellValue("A{$r}", $teks);
            $sheet->mergeCells("A{$r}:{$kolomAkhir}{$r}");
            $sheet->getStyle("A{$r}")->getFont()->setBold(true)->setSize($i === 0 ? 12 : 14);
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r++;
        }
        $r++;

        // Identitas: label di kolom A-B, nilai mulai kolom C
        foreach ($dok->identitas as $label => $nilai) {
            $sheet->setCellValue("A{$r}", $label);
            $sheet->setCellValueExplicit("C{$r}", ': ' . $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            if ($lebar >= 2) {
                $sheet->mergeCells("A{$r}:B{$r}");
            }
            $r++;
        }
        $r++;

        $barisHeaderPertama = null;
        foreach ($dok->tabel as $tabel) {
            [$r, $awalHeader, $akhirHeader] = $this->tulisTabel($sheet, $tabel, $r);
            $barisHeaderPertama ??= [$awalHeader, $akhirHeader];
            $r += 2;
        }

        if ($dok->catatan) {
            $sheet->setCellValue("A{$r}", $dok->catatan);
            $sheet->getStyle("A{$r}")->getFont()->setItalic(true)->setSize(9);
            $r += 2;
        }

        $this->tulisTandaTangan($sheet, $dok->tandaTangan, $r, $lebar);

        // Lebar kolom mengikuti tabel terlebar
        $acuan = collect($dok->tabel)->sortByDesc(fn (Tabel $t) => $t->jumlahKolom())->first();
        foreach ($acuan?->kolom ?? [] as $i => $k) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($k['lebar']);
        }

        // Tata letak halaman: lanskap, muat selebar kertas, header tabel diulang tiap halaman
        $setup = $sheet->getPageSetup();
        $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $setup->setPaperSize($kertas === 'A4' ? PageSetup::PAPERSIZE_A4 : PageSetup::PAPERSIZE_FOLIO);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
        if (count($dok->tabel) === 1 && $barisHeaderPertama) {
            $setup->setRowsToRepeatAtTopByStartAndEnd($barisHeaderPertama[0], $barisHeaderPertama[1]);
        }
        $sheet->getPageMargins()->setLeft(0.4)->setRight(0.4)->setTop(0.5)->setBottom(0.5);
        $sheet->setShowGridlines(false);
    }

    /**
     * @return array{0: int, 1: int, 2: int} [baris berikutnya, baris header awal, baris header akhir]
     */
    private function tulisTabel(Worksheet $sheet, Tabel $tabel, int $r): array
    {
        $kolomAkhir = Coordinate::stringFromColumnIndex(max(1, $tabel->jumlahKolom()));

        if ($tabel->judul) {
            $sheet->setCellValue("A{$r}", $tabel->judul);
            $sheet->getStyle("A{$r}")->getFont()->setBold(true);
            $r++;
        }

        $awalHeader = $r;

        // Header bertingkat: letakkan sel di petak kosong berikutnya (memperhitungkan rowspan)
        $terisi = [];
        foreach ($tabel->header as $i => $barisHeader) {
            $c = 1;
            foreach ($barisHeader as $sel) {
                while (isset($terisi[$i][$c])) {
                    $c++;
                }
                $kiri = Coordinate::stringFromColumnIndex($c);
                $kanan = Coordinate::stringFromColumnIndex($c + $sel['colspan'] - 1);
                $atas = $r + $i;
                $bawah = $atas + $sel['rowspan'] - 1;
                $sheet->setCellValue("{$kiri}{$atas}", $sel['teks']);
                if ($kiri !== $kanan || $atas !== $bawah) {
                    $sheet->mergeCells("{$kiri}{$atas}:{$kanan}{$bawah}");
                }
                for ($dr = 0; $dr < $sel['rowspan']; $dr++) {
                    for ($dc = 0; $dc < $sel['colspan']; $dc++) {
                        $terisi[$i + $dr][$c + $dc] = true;
                    }
                }
                $c += $sel['colspan'];
            }
        }
        $r += count($tabel->header);

        if ($tabel->nomorKolom) {
            foreach (range(1, $tabel->jumlahKolom()) as $c) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $r, (string) $c);
            }
            $sheet->getStyle("A{$r}:{$kolomAkhir}{$r}")->getFont()->setItalic(true)->setSize(8);
            $r++;
        }
        $akhirHeader = $r - 1;

        $gayaHeader = $sheet->getStyle("A{$awalHeader}:{$kolomAkhir}{$akhirHeader}");
        $gayaHeader->getFont()->setBold(true);
        $gayaHeader->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $gayaHeader->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E5E7EB');

        // Data
        $awalData = $r;
        foreach ($tabel->baris as $baris) {
            $this->tulisBaris($sheet, $tabel, $baris, $r);
            $r++;
        }

        if ($tabel->baris === []) {
            $sheet->setCellValue("A{$r}", 'Tidak ada data.');
            $sheet->mergeCells("A{$r}:{$kolomAkhir}{$r}");
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r++;
        }

        if ($tabel->baris !== []) {
            foreach ($tabel->kolom as $i => $k) {
                $huruf = Coordinate::stringFromColumnIndex($i + 1);
                $rentang = "{$huruf}{$awalData}:{$huruf}" . ($r - 1);
                $gaya = $sheet->getStyle($rentang);
                $gaya->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
                match ($k['format']) {
                    Tabel::UANG => $gaya->getNumberFormat()->setFormatCode(self::FORMAT_UANG),
                    Tabel::ANGKA => $gaya->getNumberFormat()->setFormatCode(self::FORMAT_ANGKA),
                    Tabel::TENGAH => $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER),
                    default => null,
                };
            }
        }

        // Total
        if ($tabel->total !== null) {
            $this->tulisBaris($sheet, $tabel, $tabel->total, $r);
            $gabung = $tabel->lebarLabelTotal();
            if ($gabung > 1) {
                $sheet->mergeCells("A{$r}:" . Coordinate::stringFromColumnIndex($gabung) . $r);
            }
            $sheet->getStyle("A{$r}:{$kolomAkhir}{$r}")->getFont()->setBold(true);
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            foreach ($tabel->kolom as $i => $k) {
                if (in_array($k['format'], [Tabel::UANG, Tabel::ANGKA], true)) {
                    $huruf = Coordinate::stringFromColumnIndex($i + 1);
                    $sheet->getStyle("{$huruf}{$r}")->getNumberFormat()
                        ->setFormatCode($k['format'] === Tabel::UANG ? self::FORMAT_UANG : self::FORMAT_ANGKA);
                }
            }
            $r++;
        }

        $sheet->getStyle("A{$awalHeader}:{$kolomAkhir}" . ($r - 1))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        return [$r, $awalHeader, $akhirHeader];
    }

    private function tulisBaris(Worksheet $sheet, Tabel $tabel, array $baris, int $r): void
    {
        foreach (array_values($baris) as $i => $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }
            $sel = Coordinate::stringFromColumnIndex($i + 1) . $r;
            $format = $tabel->kolom[$i]['format'] ?? Tabel::TEKS;
            if (in_array($format, [Tabel::UANG, Tabel::ANGKA], true) && is_numeric($nilai)) {
                $sheet->setCellValue($sel, $nilai + 0);
            } else {
                // Teks eksplisit: kode barang dan register (000001) tidak diubah jadi angka
                $sheet->setCellValueExplicit($sel, (string) $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
    }

    private function tulisTandaTangan(Worksheet $sheet, array $tandaTangan, int $r, int $lebar): void
    {
        $n = count($tandaTangan);
        if ($n === 0) {
            return;
        }

        foreach ($tandaTangan as $i => $ttd) {
            // Bagi lebar dokumen rata; blok pertama di kiri, terakhir di kanan
            $kolom = $n === 1 ? max(1, $lebar - 3) : (int) round(1 + $i * max(0, $lebar - 3) / ($n - 1));
            $huruf = Coordinate::stringFromColumnIndex(max(1, $kolom));
            $baris = [
                $r => $ttd['atas'],
                $r + 1 => $ttd['jabatan'],
                $r + 5 => $ttd['nama'] ?? '(..................................)',
                $r + 6 => $ttd['nip'] ? 'NIP. ' . $ttd['nip'] : 'NIP.',
            ];
            foreach ($baris as $br => $teks) {
                $sheet->setCellValueExplicit("{$huruf}{$br}", $teks, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $sheet->getStyle("{$huruf}" . ($r + 5))->getFont()->setBold(true)->setUnderline(true);
        }
    }

    private static function namaSheetUnik(string $nama, array &$terpakai): string
    {
        // Nama sheet Excel: maks 31 karakter, tanpa \ / ? * [ ] :
        $dasar = mb_substr(trim(preg_replace('/[\\\\\/?*\[\]:]+/', ' ', $nama)) ?: 'Laporan', 0, 31);
        $hasil = $dasar;
        $i = 2;
        while (in_array(mb_strtolower($hasil), $terpakai, true)) {
            $akhiran = " ({$i})";
            $hasil = mb_substr($dasar, 0, 31 - mb_strlen($akhiran)) . $akhiran;
            $i++;
        }
        $terpakai[] = mb_strtolower($hasil);

        return $hasil;
    }
}
