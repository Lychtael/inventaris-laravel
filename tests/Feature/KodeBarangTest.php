<?php

use App\Models\KodeBarang;
use App\Models\User;

test('level, induk dan KIB diturunkan dari kode', function () {
    $kode = KodeBarang::create(['kode' => " 1.3.2.05.002.006.002 ", 'uraian' => 'Televisi']);

    expect($kode->kode)->toBe('1.3.2.05.002.006.002')
        ->and($kode->level)->toBe(7)
        ->and($kode->kode_induk)->toBe('1.3.2.05.002.006')
        ->and($kode->kib)->toBe('B');
});

test('jenjang dasar Permendagri tersedia setelah migrasi', function () {
    expect(KodeBarang::where('kode', '1.3.3')->value('uraian'))->toBe('Gedung dan Bangunan');
});

test('form aset menolak kode barang yang belum terdaftar', function () {
    $this->actingAs(User::factory()->create())
        ->post('/barang', ['kode_barang' => '9.9.9.99', 'nama_barang' => 'Uji'])
        ->assertSessionHasErrors('kode_barang');
});

test('admin bisa impor daftar kode dari csv', function () {
    $csv = "No,Kode,Uraian\n1,1.3.2.05.002.006.002,Televisi\n2,1.3.2.10.001.002.001,Personal Computer\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('kode.csv', $csv);

    $this->actingAs(User::factory()->admin()->create())
        ->post('/kode-barang/impor', ['file' => $file])
        ->assertRedirect(route('kode-barang.index'));

    expect(KodeBarang::where('kode', '1.3.2.10.001.002.001')->value('uraian'))->toBe('Personal Computer');
});
