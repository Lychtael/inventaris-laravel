<?php

use App\Models\Kondisi;
use App\Models\User;

test('dashboard menampilkan jumlah unit, nilai, dan sebaran KIB', function () {
    $baik = Kondisi::where('kode', 'B')->value('id');
    buatAset(['register' => '1', 'kode_barang' => '1.3.2.05.002.006.002', 'id_kondisi' => $baik, 'harga' => 675000, 'tahun_pembelian' => 1997]);
    buatAset(['register' => '1', 'kode_barang' => '1.3.3.01.001.001.001', 'id_kondisi' => $baik, 'harga' => 1000000, 'tahun_pembelian' => 2020]);

    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertViewHas('totalUnit', 2)
        ->assertViewHas('totalNilai', 1675000.0)
        ->assertViewHas('totalBarangBaik', 2)
        ->assertSee('Rp 1.675.000')
        ->assertSee('KIB C - Gedung dan Bangunan');
});

test('filter dinas di dashboard hanya berlaku untuk admin', function () {
    buatAset(['register' => '1']);

    $this->actingAs(User::factory()->create())
        ->get('/dashboard?id_dinas=999999')
        ->assertOk()
        ->assertViewHas('totalUnit', 1);
});
