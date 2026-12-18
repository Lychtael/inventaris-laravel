<?php

use App\Models\MasaManfaat;
use App\Models\User;
use App\Penyusutan\Penyusutan;

test('garis lurus: komputer 4 tahun disusutkan 25 persen per tahun', function () {
    // Kode 1.3.2.10... cocok dengan awalan 1.3.2.10 (Komputer, 4 tahun) dari migration
    $aset = buatAset(['register' => '1', 'kode_barang' => '1.3.2.10.01.02.001', 'harga' => 8000000, 'tahun_pembelian' => 2022]);
    $p = new Penyusutan();

    expect($p->hitung($aset, 2022))->toMatchArray(['masa' => 4, 'umur' => 1, 'beban' => 2000000.0, 'akumulasi' => 2000000.0, 'nilai_buku' => 6000000.0])
        ->and($p->hitung($aset, 2024))->toMatchArray(['umur' => 3, 'akumulasi' => 6000000.0, 'nilai_buku' => 2000000.0])
        ->and($p->hitung($aset, 2027))->toMatchArray(['beban' => 0.0, 'akumulasi' => 8000000.0, 'nilai_buku' => 0.0, 'keterangan' => 'Telah habis disusutkan'])
        ->and($p->hitung($aset, 2021)['keterangan'])->toBe('Belum diperoleh');
});

test('awalan kode terpanjang menang dan 0 tahun berarti tidak disusutkan', function () {
    MasaManfaat::create(['kode_awalan' => '1.3.2.10.01.02', 'uraian' => 'Laptop khusus', 'tahun' => 2]);
    $laptop = buatAset(['register' => '1', 'kode_barang' => '1.3.2.10.01.02.001', 'harga' => 1000, 'tahun_pembelian' => 2024]);
    $tanah = buatAset(['register' => '1', 'kode_barang' => '1.3.1.01.01.01.001', 'harga' => 5000, 'tahun_pembelian' => 2000]);

    $p = new Penyusutan();
    expect($p->masaManfaat($laptop))->toBe(2)
        ->and($p->hitung($tanah, 2024))->toMatchArray(['masa' => 0, 'nilai_buku' => 5000.0, 'keterangan' => 'Tidak disusutkan']);
});

test('kode lama memakai masa manfaat cadangan per KIB', function () {
    $aset = buatAset(['register' => '1', 'kode_barang' => null, 'kib' => 'B', 'harga' => 500, 'tahun_pembelian' => 2024]);

    expect((new Penyusutan())->masaManfaat($aset))->toBe(config('inventaris.masa_manfaat_kib.B'));
});

test('laporan penyusutan bisa dicetak dan admin bisa mengubah masa manfaat', function () {
    buatAset(['register' => '1', 'harga' => 4000000, 'tahun_pembelian' => 2023]);
    $admin = User::factory()->create(['id_peran' => User::PERAN_ADMIN]);

    $this->actingAs($admin)->get(route('laporan.tampil', ['jenis' => 'penyusutan', 'tahun_penyusutan' => 2024]))
        ->assertOk()
        ->assertSee('DAFTAR PENYUSUTAN ASET TETAP')
        ->assertSee('31 Desember 2024');

    $komputer = MasaManfaat::where('kode_awalan', '1.3.2.10')->first();
    $this->put(route('masa-manfaat.update'), ['baris' => [$komputer->id => ['uraian' => 'Komputer', 'tahun' => 5]]])
        ->assertSessionHas('success');
    expect($komputer->fresh()->tahun)->toBe(5);
});
