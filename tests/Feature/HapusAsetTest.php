<?php

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\JenisBarang;
use App\Models\Kondisi;
use App\Models\Peminjaman;
use App\Models\StatusAset;
use App\Models\SumberBarang;
use App\Models\User;

function buatAset(array $atribut = []): Barang
{
    $bidang = Bidang::first();

    return Barang::create($atribut + [
        'id_dinas' => $bidang->id_dinas,
        'id_bidang' => $bidang->id,
        'id_jenis' => JenisBarang::first()->id,
        'id_sumber' => SumberBarang::first()->id,
        'id_kondisi' => Kondisi::first()->id,
        'id_status_aset' => StatusAset::where('nama_status', 'Tersedia')->value('id'),
        'nama_barang' => 'Laptop Uji',
        'kode_barang' => '1.3.2.10.01.02.001',
    ]);
}

test('aset yang pernah dipinjam tetap bisa dihapus dan riwayatnya tidak hilang', function () {
    $user = User::factory()->create();
    $aset = buatAset(['register' => '1']);
    Peminjaman::create([
        'id_barang' => $aset->id,
        'peminjam_eksternal' => 'Bidang TIK',
        'tanggal_pinjam' => now()->subWeek(),
        'tanggal_kembali' => now(),
        'status_pinjam' => 'Dikembalikan',
    ]);

    $this->actingAs($user)->delete("/barang/{$aset->id}")
        ->assertSessionHas('success');

    expect(Barang::find($aset->id))->toBeNull()
        ->and(Barang::withTrashed()->find($aset->id)->trashed())->toBeTrue()
        ->and(Peminjaman::first()->barang->nama_barang)->toBe('Laptop Uji');
});

test('register aset yang sudah dihapus tidak dipakai ulang', function () {
    buatAset(['register' => '5'])->delete();

    expect(Barang::registerBerikutnya('1.3.2.10.01.02.001'))->toBe(6);
});
