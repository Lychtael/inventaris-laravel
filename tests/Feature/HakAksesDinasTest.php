<?php

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\User;

/** Dinas kedua beserta satu asetnya, untuk menguji pembatasan. */
function dinasLain(): array
{
    $dinas = Dinas::create(['nama_dinas' => 'Dinas Lain Uji']);
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Lain Uji', 'id_dinas' => $dinas->id]);
    $aset = buatAset(['register' => '1', 'nama_barang' => 'Aset Dinas Lain', 'id_dinas' => $dinas->id, 'id_bidang' => $bidang->id]);

    return [$dinas, $bidang, $aset];
}

function userDinas(int $idDinas): User
{
    return User::factory()->create(['id_peran' => 2, 'id_dinas' => $idDinas]);
}

test('user dinas hanya melihat aset dinasnya sendiri', function () {
    [, , $asetLain] = dinasLain();
    $asetSendiri = buatAset(['register' => '1', 'nama_barang' => 'Aset Dinas Sendiri']);

    $user = userDinas($asetSendiri->id_dinas);
    $this->actingAs($user)->get(route('barang.index'))
        ->assertOk()
        ->assertSee('Aset Dinas Sendiri')
        ->assertDontSee('Aset Dinas Lain');

    $this->actingAs($user)->get(route('barang.show', $asetLain))->assertNotFound();
});

test('admin dan user tanpa dinas tetap melihat semua aset', function () {
    dinasLain();
    buatAset(['register' => '1', 'nama_barang' => 'Aset Dinas Sendiri']);

    $admin = User::factory()->create(['id_peran' => User::PERAN_ADMIN, 'id_dinas' => Dinas::first()->id]);
    $this->actingAs($admin);
    expect(Barang::count())->toBe(2);

    $this->actingAs(User::factory()->create(['id_peran' => 2]));
    expect(Barang::count())->toBe(2);
});

test('user dinas tidak bisa menambah aset ke dinas lain', function () {
    [$dinasLain, $bidangLain] = dinasLain();
    $user = userDinas(Bidang::first()->id_dinas);

    $this->actingAs($user)->post(route('barang.store'), [
        'id_dinas' => $dinasLain->id, 'id_bidang' => $bidangLain->id,
        'id_jenis' => App\Models\JenisBarang::first()->id, 'id_sumber' => App\Models\SumberBarang::first()->id,
        'id_kondisi' => App\Models\Kondisi::first()->id,
        'id_status_aset' => App\Models\StatusAset::first()->id,
        'nama_barang' => 'Selundupan',
    ])->assertSessionHasErrors(['id_dinas', 'id_bidang']);
});

test('register baru tetap melanjutkan register dinas lain dengan kode sama', function () {
    dinasLain(); // register 000001 untuk kode 1.3.2.10.01.02.001 di dinas lain
    $this->actingAs(userDinas(Bidang::first()->id_dinas));

    expect(Barang::registerBerikutnya('1.3.2.10.01.02.001'))->toBe(2);
});

test('laporan user dinas selalu terkunci ke dinasnya', function () {
    [$dinasLain] = dinasLain();
    $idDinasSendiri = Bidang::first()->id_dinas;
    $this->actingAs(userDinas($idDinasSendiri));

    $filter = App\Laporan\FilterLaporan::dariRequest(new Illuminate\Http\Request());
    expect($filter->idDinas)->toBe($idDinasSendiri);

    $this->get(route('laporan.tampil', ['jenis' => 'buku-inventaris', 'id_dinas' => $dinasLain->id]))
        ->assertSessionHasErrors('id_dinas');
});
