<?php

use App\Laporan\FilterLaporan;
use App\Laporan\PenyusunLaporan;
use App\Models\Barang;
use App\Models\KodeBarang;
use App\Models\MutasiBarang;
use App\Models\User;
use Illuminate\Http\Request;

test('penghapusan dengan SK mencatat mutasi dan mengeluarkan aset dari daftar aktif', function () {
    $aset = buatAset(['register' => '1', 'nama_barang' => 'Printer Rusak', 'harga' => 2500000]);

    $this->actingAs(User::factory()->create())
        ->post(route('mutasi.store', $aset), [
            'jenis' => 'penghapusan', 'tanggal' => '2024-06-01', 'nomor_dokumen' => '028/SK-HPS/2024', 'alasan' => 'Rusak berat / tidak dapat digunakan',
        ])
        ->assertRedirect(route('mutasi.index', ['jenis' => 'penghapusan']));

    expect(Barang::find($aset->id))->toBeNull()
        ->and(MutasiBarang::where('id_barang', $aset->id)->where('jenis', 'penghapusan')->value('nilai_lama'))->toEqual('2500000.00');
});

test('penghapusan tanpa nomor SK ditolak', function () {
    $aset = buatAset(['register' => '1']);

    $this->actingAs(User::factory()->create())
        ->post(route('mutasi.store', $aset), ['jenis' => 'penghapusan', 'tanggal' => '2024-06-01', 'alasan' => 'Hilang'])
        ->assertSessionHasErrors('nomor_dokumen');

    expect(Barang::find($aset->id))->not->toBeNull();
});

test('reklasifikasi memberi register baru di kode tujuan dan mengubah KIB', function () {
    KodeBarang::firstOrCreate(['kode' => '1.3.6.01.01.001.001'], ['uraian' => 'KDP Gedung']);
    $aset = buatAset(['register' => '5', 'kode_barang' => '1.3.2.05.002.006.002']);
    buatAset(['register' => '3', 'kode_barang' => '1.3.6.01.01.001.001']);

    $this->actingAs(User::factory()->create())
        ->post(route('mutasi.store', $aset), [
            'jenis' => 'reklasifikasi', 'tanggal' => now()->toDateString(), 'kode_barang_baru' => '1.3.6.01.01.001.001',
        ])
        ->assertRedirect(route('barang.show', $aset));

    $aset->refresh();
    $mutasi = $aset->mutasi()->where('jenis', 'reklasifikasi')->first();
    expect($aset->kode_barang)->toBe('1.3.6.01.01.001.001')
        ->and($aset->register)->toBe('000004')
        ->and($aset->kib)->toBe('F')
        ->and($mutasi->data_lama)->toMatchArray(['kode_barang' => '1.3.2.05.002.006.002', 'register' => '000005', 'kib' => 'B']);
});

test('menambah aset lewat form mencatat penambahan, mengubah harga mencatat koreksi', function () {
    KodeBarang::firstOrCreate(['kode' => '1.3.2.05.002.006.002'], ['uraian' => 'Televisi']);
    $user = User::factory()->create();
    $bidang = App\Models\Bidang::first();
    $data = [
        'id_dinas' => $bidang->id_dinas, 'id_bidang' => $bidang->id,
        'id_jenis' => App\Models\JenisBarang::first()->id, 'id_sumber' => App\Models\SumberBarang::first()->id,
        'id_kondisi' => App\Models\Kondisi::first()->id,
        'id_status_aset' => App\Models\StatusAset::where('nama_status', 'Tersedia')->value('id'),
        'nama_barang' => 'Televisi', 'kode_barang' => '1.3.2.05.002.006.002', 'harga' => 1000000, 'jumlah' => 2,
    ];

    $this->actingAs($user)->post(route('barang.store'), $data)->assertSessionHasNoErrors();
    $aset = Barang::where('nama_barang', 'Televisi')->orderBy('id')->first();
    expect(MutasiBarang::where('jenis', 'penambahan')->count())->toBe(2);

    $this->actingAs($user)->put(route('barang.update', $aset), ['register' => $aset->register, 'harga' => 900000] + $data)
        ->assertSessionHasNoErrors();
    expect($aset->mutasi()->where('jenis', 'koreksi_nilai')->first()->uraian)->toBe('Rp 1.000.000 menjadi Rp 900.000');
});

test('laporan mutasi menghitung saldo awal, bertambah, berkurang, dan saldo akhir', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Data awal (tanpa catatan penambahan) -> saldo awal
    $lama = buatAset(['register' => '1', 'kode_barang' => '1.3.2.05.002.006.002', 'harga' => 1000]);
    // Ditambah dalam periode
    $baru = buatAset(['register' => '2', 'kode_barang' => '1.3.2.05.002.006.002', 'harga' => 500]);
    MutasiBarang::catat($baru, MutasiBarang::PENAMBAHAN, ['tanggal' => '2024-03-01', 'nilai_baru' => 500]);
    // Data awal yang dihapuskan dalam periode
    $hapus = buatAset(['register' => '3', 'kode_barang' => '1.3.2.05.002.006.002', 'harga' => 200]);
    MutasiBarang::catat($hapus, MutasiBarang::PENGHAPUSAN, ['tanggal' => '2024-05-01', 'nomor_dokumen' => 'SK-1', 'nilai_lama' => 200]);
    $hapus->delete();
    // Salah input (dihapus tanpa SK) -> tidak dihitung
    buatAset(['register' => '4', 'kode_barang' => '1.3.2.05.002.006.002', 'harga' => 999])->delete();

    $filter = FilterLaporan::dariRequest(new Request(['periode_dari' => '2024-01-01', 'periode_sampai' => '2024-12-31']));
    [$rekap] = (new PenyusunLaporan($filter))->mutasi()->tabel;
    $kibB = $rekap->baris[0];

    // Kolom: KIB, Uraian, awal(unit,nilai), tambah(unit,nilai), kurang(unit,nilai), koreksi, akhir(unit,nilai)
    expect($kibB[0])->toBe('B')
        ->and(array_slice($kibB, 2))->toEqual([2, 1200.0, 1, 500.0, 1, 200.0, 0, 2, 1500.0]);
});
