<?php

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\JenisBarang;
use App\Models\Kondisi;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\StatusAset;
use App\Models\SumberBarang;
use App\Models\User;

function asetUntukPegawai(array $atribut = []): Barang
{
    $bidang = Bidang::first();

    return Barang::create($atribut + [
        'id_dinas' => $bidang->id_dinas,
        'id_bidang' => $bidang->id,
        'id_jenis' => JenisBarang::first()->id,
        'id_sumber' => SumberBarang::first()->id,
        'id_kondisi' => Kondisi::first()->id,
        'id_status_aset' => StatusAset::first()->id,
        'nama_barang' => 'Laptop',
    ]);
}

test('pegawai dicari tanpa beda huruf besar kecil dan spasi', function () {
    $a = Pegawai::cariAtauBuat('ABUY  SOBUR');
    $b = Pegawai::cariAtauBuat(' abuy sobur ');

    expect($b->id)->toBe($a->id)
        ->and(Pegawai::cariAtauBuat('-'))->toBeNull();
});

test('pergantian pengguna aset tercatat di riwayat', function () {
    $lama = Pegawai::create(['nama' => 'Pegawai Lama']);
    $baru = Pegawai::create(['nama' => 'Pegawai Baru']);
    $aset = asetUntukPegawai(['id_pengguna' => $lama->id]);

    $aset->update(['id_pengguna' => $baru->id]);

    $riwayat = $aset->riwayatPengguna()->orderBy('id')->get();
    expect($riwayat)->toHaveCount(2)
        ->and($riwayat[0]->id_pegawai)->toBe($lama->id)
        ->and($riwayat[0]->tanggal_selesai)->not->toBeNull()
        ->and($riwayat[1]->id_pegawai)->toBe($baru->id)
        ->and($riwayat[1]->tanggal_selesai)->toBeNull();
});

test('gabungkan pegawai duplikat memindahkan aset dan ruangan', function () {
    $utama = Pegawai::create(['nama' => 'ASEP ROCHMANSYAH, S.Si. M.A.P.']);
    $duplikat = Pegawai::create(['nama' => 'ASEP ROCHMANSYAH, S.Si', 'nip' => '197001011990031001']);
    $aset = asetUntukPegawai(['id_pengguna' => $duplikat->id]);
    $ruang = Lokasi::create(['nama_lokasi' => 'STATISTIK - KORPRI', 'id_penanggung_jawab' => $duplikat->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/pegawai/{$duplikat->id}/gabung", ['id_tujuan' => $utama->id])
        ->assertRedirect();

    expect(Pegawai::find($duplikat->id))->toBeNull()
        ->and($aset->fresh()->id_pengguna)->toBe($utama->id)
        ->and($ruang->fresh()->id_penanggung_jawab)->toBe($utama->id)
        ->and($utama->fresh()->nip)->toBe('197001011990031001');
});
