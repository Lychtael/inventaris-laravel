<?php

use App\Models\Kondisi;
use App\Models\LogAktivitas;
use App\Models\User;

test('perubahan aset tercatat dengan nilai lama, nilai baru, dan id record', function () {
    $aset = buatAset(['register' => '1', 'merk_type' => 'Lama']);
    $this->actingAs($user = User::factory()->create());

    $rusak = Kondisi::cariAtauBuat('RB');
    $aset->update(['merk_type' => 'Baru', 'id_kondisi' => $rusak->id]);

    $log = LogAktivitas::where('tabel', 'barang')->where('id_record', $aset->id)->latest('id')->first();
    expect($log->aksi)->toBe('UBAH')
        ->and($log->id_pengguna)->toBe($user->id)
        ->and($log->nilai_lama['merk_type'])->toBe('Lama')
        ->and($log->nilai_baru)->toMatchArray(['merk_type' => 'Baru', 'id_kondisi' => $rusak->id])
        ->and($log->nilai_baru)->not->toHaveKey('updated_at')
        ->and(LogAktivitas::tampilkanNilai('id_kondisi', $rusak->id))->toBe($rusak->nama_kondisi);
});

test('simpan tanpa perubahan tidak membuat log', function () {
    $aset = buatAset(['register' => '1']);
    $jumlah = LogAktivitas::count();

    $aset->save();

    expect(LogAktivitas::count())->toBe($jumlah);
});

test('log menyimpan alamat IP dan bisa difilter per record', function () {
    $aset = buatAset(['register' => '1']);
    $admin = User::factory()->create(['id_peran' => User::PERAN_ADMIN]);

    $this->actingAs($admin)->put(route('barang.update', $aset), array_merge(
        $aset->only(['id_dinas', 'id_bidang', 'id_jenis', 'id_sumber', 'id_kondisi', 'id_status_aset', 'nama_barang', 'kode_barang', 'register']),
        ['merk_type' => 'Merk Audit'],
    ))->assertSessionHasNoErrors();

    $log = LogAktivitas::where('id_record', $aset->id)->latest('id')->first();
    expect($log->ip_address)->toBe('127.0.0.1');

    $this->get(route('log.index', ['tabel' => 'barang', 'id_record' => $aset->id]))
        ->assertOk()
        ->assertSee('Merk Audit');
});
