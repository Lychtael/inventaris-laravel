<?php

use App\Imports\PembacaBukuInventaris;

/**
 * Baris tiruan sheet "BI U SENSUS": kop 12 baris, header 2 baris + baris
 * penomoran kolom, data mulai baris ke-16, lalu blok tanda tangan.
 */
function sheetSensus(array $data): array
{
    $kop = array_fill(0, 12, []);
    $kop[1] = ['PEMERINTAH KABUPATEN BANDUNG'];
    $kop[2] = ['BUKU INVENTARIS'];

    return array_merge($kop, [
        ['NOMOR', null, null, 'SPESIFIKASI BARANG', null, null, 'Bahan', 'Asal/Cara Perolehan Barang', "Tahun Pem-\nbelian",
            "Ukuran\nBarang/\nKonstruksi\n(P, S, D)", 'Satuan', "Keadaan\nBarang\n(B/KB/RB)", 'JUMLAH', null, 'Keterangan',
            'Lokasi', 'Penanggung Jawab Ruangan', 'Pengguna', 'Status'],
        ['Urut', 'Kode Barang', 'Register', 'Nama / Jenis Barang', "Merk/\nType", "No. Sertifikat\nNo. Pabrik\nNo. Chasis\nNo. Mesin",
            null, null, null, null, null, null, 'Barang', 'Harga'],
        ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', 16.0, 17.0, 18.0, 19.0],
    ], $data, [
        [],
        [null, null, null, 'MENGETAHUI'],
        [null, null, null, 'Kepala Dinas'],
    ]);
}

test('sheet BI U SENSUS terbaca dengan kop dan header bertingkat', function () {
    $pembaca = new PembacaBukuInventaris();
    $hasil = $pembaca->baca(sheetSensus([
        [1.0, '1.3.2.05.002.006.002', '000001', 'Televisi', 'Sharp', '-', null, 'Pembelian', 1997.0, null, null, 'Baik', 1.0, 675000.0,
            '-', 'GUDANG KANDAGA', 'ABUY SOBUR', 'ABUY SOBUR', 'Hilang'],
        [2.0, '1.3.3.01.001.001.001', '000003', 'Bangunan Gedung Kantor Permanen', '-', '-', 'Beton', 'Pembelian', 1997.0, '950', 'M2',
            'Baik', 1.0, 934291460.0, 'eks Dinsos', '-', '-', '-', 'KIB C'],
    ]));

    expect($hasil)->toHaveCount(2);
    expect($hasil[0])->toMatchArray([
        'baris' => 16,
        'kode_barang' => '1.3.2.05.002.006.002',
        'register_awal' => 1,
        'nama_barang' => 'Televisi',
        'merk_type' => 'Sharp',
        'nomor_spek' => null,
        'asal' => 'Pembelian',
        'tahun_pembelian' => 1997,
        'keadaan' => 'Baik',
        'jumlah' => 1,
        'harga_satuan' => 675000.0,
        'lokasi' => 'GUDANG KANDAGA',
        'penanggung_jawab' => 'ABUY SOBUR',
        'pengguna' => 'ABUY SOBUR',
        'status' => 'Hilang',
    ]);
    expect($hasil[1])->toMatchArray(['bahan' => 'Beton', 'ukuran' => '950', 'satuan' => 'M2', 'status' => 'KIB C', 'lokasi' => null]);
});

test('sheet BUKU INVENTARIS dengan kolom bergeser satu tetap terbaca', function () {
    $baris = [
        [],
        [null, 'NOMOR', null, null, 'SPESIFIKASI BARANG', null, null, 'Bahan', 'Asal/Cara Perolehan Barang', 'Tahun Pembelian',
            'Ukuran', 'Satuan', 'Keadaan Barang (B/KB/RB)', 'JUMLAH', null, 'Keterangan'],
        [null, 'Urut', 'Kode Barang', 'Register', 'Nama / Jenis Barang', 'Merk/Type', 'No. Sertifikat', null, null, null, null, null, null,
            'Barang', 'Harga'],
        [null, '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15'],
        [1.0, 1.0, '1.3.2.05.001.004.005', '000001', 'Filing Cabinet Besi', 'Brother / besi', '-', null, 'Pembelian', 2004.0, null, null,
            'Baik', 1.0, 3000000.0],
        [null, null, 'MENGETAHUI'],
    ];

    $hasil = (new PembacaBukuInventaris())->baca($baris);

    expect($hasil)->toHaveCount(1)
        ->and($hasil[0])->toMatchArray([
            'baris' => 5,
            'kode_barang' => '1.3.2.05.001.004.005',
            'register_awal' => 1,
            'nama_barang' => 'Filing Cabinet Besi',
            'tahun_pembelian' => 2004,
            'harga_satuan' => 3000000.0,
            'lokasi' => null,
        ]);
});

test('rentang register yang diulang per baris dibagi berurutan', function () {
    $baris = fn (string $register) => [null, '1.3.2.10.001.002.001', $register, 'Personal Computer', 'HP', '-', null, 'Pembelian',
        2022.0, null, 'Unit', 'Baik', 1.0, 5000000.0];

    $pembaca = new PembacaBukuInventaris();
    $hasil = $pembaca->baca(sheetSensus([
        $baris('000120 s/d 000127'),
        $baris('000120 s/d 000127'),
        $baris('000120 s/d 000127'),
        $baris("'000005"),
        $baris('000002 s/d 000001'),
    ]));

    expect(array_column($hasil, 'register_awal'))->toBe([120, 121, 122, 5, 1])
        ->and($pembaca->peringatan)->toHaveCount(1)
        ->and($pembaca->peringatan[0])->toContain('terbalik');
});

test('baris tanpa keadaan dilaporkan sebagai peringatan', function () {
    $pembaca = new PembacaBukuInventaris();
    $hasil = $pembaca->baca(sheetSensus([
        [null, '1.3.2.05.002.006.002', '000009', 'Televisi', 'Sharp', '-', null, 'Pembelian', 1997.0, null, null, null, 1.0, 675000.0],
    ]));

    expect($hasil)->toBe([])
        ->and($pembaca->peringatan[0])->toContain('Baris 16');
});

test('sheet tanpa header dikenali menolak dibaca', function () {
    $pembaca = new PembacaBukuInventaris();

    expect($pembaca->punyaHeader([['LABEL'], ['12', '1', '10']]))->toBeFalse();
});

test('baris ber-register dengan JUMLAH kelompok dibaca satu unit per baris', function () {
    $baris = fn (string $register, float $jumlah) => [null, '1.3.2.05.002.001.024', $register, 'Meja 1/2 Biro', '-', '-', null,
        'Pembelian', 2004.0, null, null, 'Baik', $jumlah, 1000000.0];

    $pembaca = new PembacaBukuInventaris();
    $hasil = $pembaca->baca(sheetSensus([
        $baris('000001', 4.0),
        $baris('000002', 1.0),
        $baris('000003', 1.0),
        $baris('000004', 1.0),
    ]));

    expect(array_column($hasil, 'jumlah'))->toBe([1, 1, 1, 1])
        ->and(array_column($hasil, 'harga_satuan'))->toBe([1000000.0, 1000000.0, 1000000.0, 1000000.0])
        ->and($pembaca->peringatan[0])->toContain('1 baris punya register sendiri');
});

test('baris tanpa register memakai JUMLAH sebagai banyak unit dan harga total', function () {
    $hasil = (new PembacaBukuInventaris())->baca(sheetSensus([
        [null, '1.3.2.10.002.004.033', '-', 'Switch TP-LINK', 'TP-LINK', '-', null, 'Pembelian', 2022.0, null, 'Unit', 'Baik',
            128.0, 44697600.0],
    ]));

    expect($hasil[0]['jumlah'])->toBe(128)
        ->and($hasil[0]['harga_satuan'])->toBe(349200.0);
});
