<?php

use App\Models\Barang;
use App\Models\Dinas;
use App\Models\User;

test('label memuat kode lokasi tersegmen, kode barang, dan alamat QR', function () {
    $aset = buatAset(['register' => '7', 'kode_barang' => '1.3.2.05.002.006.002', 'nama_barang' => 'Televisi', 'tahun_pembelian' => 1997]);
    $aset->dinas->update(['kode_lokasi' => ' 12.01. 10.01 ']);

    $this->actingAs(User::factory()->create())
        ->get(route('label.cetak', ['status_label' => 'belum']))
        ->assertOk()
        ->assertSee('Televisi')
        ->assertSeeInOrder(['<span>12</span>', '<span>01</span>', '<span>10</span>', '<span>01</span>', '1997'], false)
        ->assertSee(route('aset.qr', ['kode' => '1.3.2.05.002.006.002', 'register' => '000007']));

    expect($aset->dinas->fresh()->kode_lokasi)->toBe('12.01.10.01');
});

test('aset yang sudah dilabel tidak ikut cetak label "belum dilabel"', function () {
    buatAset(['register' => '1', 'nama_barang' => 'Sudah Ditempel', 'sudah_label' => true]);
    buatAset(['register' => '2', 'nama_barang' => 'Belum Ditempel']);

    $this->actingAs(User::factory()->create())
        ->get(route('label.cetak', ['status_label' => 'belum']))
        ->assertSee('Belum Ditempel')
        ->assertDontSee('Sudah Ditempel');
});

test('tandai sudah dilabel mengisi tanggal label', function () {
    $aset = buatAset(['register' => '1']);

    $this->actingAs(User::factory()->create())
        ->post(route('label.tandai'), ['ids' => [$aset->id]])
        ->assertRedirect(route('label.index'));

    expect($aset->fresh()->sudah_label)->toBeTrue()
        ->and($aset->fresh()->tanggal_label->isToday())->toBeTrue();
});

test('QR label membuka halaman aset', function () {
    $aset = buatAset(['register' => '3', 'kode_barang' => '1.3.2.05.002.006.002']);
    $user = User::factory()->create();

    $this->actingAs($user)->get('/aset/1.3.2.05.002.006.002/000003')
        ->assertRedirect(route('barang.show', $aset));

    // Hasil scan di aplikasi berupa alamat utuh, atau ketikan "kode / register"
    $this->actingAs($user)->get(route('scan.cari', ['q' => url('/aset/1.3.2.05.002.006.002/000003')]))
        ->assertRedirect(route('barang.show', $aset));
    $this->actingAs($user)->get(route('scan.cari', ['q' => '1.3.2.05.002.006.002 / 3']))
        ->assertRedirect(route('barang.show', $aset));
});

test('QR aset yang sudah dihapus memberi pesan, bukan 404', function () {
    $aset = buatAset(['register' => '4', 'kode_barang' => '1.3.2.05.002.006.002', 'nama_barang' => 'Kulkas Lama']);
    $aset->delete();

    $this->actingAs(User::factory()->create())
        ->get('/aset/1.3.2.05.002.006.002/000004')
        ->assertRedirect(route('scan.index'))
        ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'sudah dihapus'));
});

test('halaman QR butuh login', function () {
    $this->get('/aset/1.3.2.05.002.006.002/000001')->assertRedirect(route('login'));
});
