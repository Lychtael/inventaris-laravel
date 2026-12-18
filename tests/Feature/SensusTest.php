<?php

use App\Models\Kondisi;
use App\Models\Lokasi;
use App\Models\Sensus;
use App\Models\SensusDetail;
use App\Models\User;

function mulaiSensus(array $atribut = []): Sensus
{
    return Sensus::create($atribut + ['nama' => 'Sensus 2024', 'tanggal_mulai' => '2024-07-01', 'status' => Sensus::BERJALAN]);
}

test('sensus mencatat temuan dan ringkasannya', function () {
    $baik = Kondisi::where('kode', 'B')->value('id');
    $rusak = Kondisi::where('kode', 'RB')->value('id');
    $gudang = Lokasi::create(['nama_lokasi' => 'GUDANG']);
    $a = buatAset(['register' => '1', 'id_kondisi' => $baik]);
    $b = buatAset(['register' => '2', 'id_kondisi' => $baik]);
    buatAset(['register' => '3']);
    $sensus = mulaiSensus();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $a]), ['hasil' => 'ditemukan'])
        ->assertRedirect(route('sensus.show', $sensus));
    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $b]), [
        'hasil' => 'ditemukan', 'id_kondisi' => $rusak, 'id_lokasi' => $gudang->id, 'label_terpasang' => '1',
    ]);

    expect($sensus->ringkasan())->toMatchArray([
        'target' => 3, 'dicek' => 2, 'belum' => 1, 'ditemukan' => 2,
        'tidak_ditemukan' => 0, 'kondisi_berubah' => 1, 'pindah_lokasi' => 1,
    ]);
});

test('menyelesaikan sensus mencatat aset yang belum dicek sebagai tidak ditemukan', function () {
    $a = buatAset(['register' => '1']);
    $b = buatAset(['register' => '2']);
    $sensus = mulaiSensus();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $a]), ['hasil' => 'ditemukan']);

    $this->actingAs($user)->post(route('sensus.selesai', $sensus))->assertRedirect(route('sensus.show', $sensus));

    $sensus->refresh();
    expect($sensus->status)->toBe(Sensus::SELESAI)
        ->and($sensus->detail()->where('id_barang', $b->id)->value('hasil'))->toBe(SensusDetail::TIDAK_DITEMUKAN);

    // Setelah selesai tidak bisa dicatat lagi
    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $b]), ['hasil' => 'ditemukan'])
        ->assertSessionHas('error');
});

test('hasil sensus diterapkan ke kondisi, lokasi, label, dan status hilang', function () {
    $rusak = Kondisi::where('kode', 'RB')->value('id');
    $gudang = Lokasi::create(['nama_lokasi' => 'GUDANG']);
    $a = buatAset(['register' => '1']);
    $b = buatAset(['register' => '2']);
    $sensus = mulaiSensus();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $a]), [
        'hasil' => 'ditemukan', 'id_kondisi' => $rusak, 'id_lokasi' => $gudang->id, 'label_terpasang' => '1',
    ]);
    $this->actingAs($user)->post(route('sensus.selesai', $sensus));
    $this->actingAs($user)->post(route('sensus.terapkan', $sensus), ['tandai_hilang' => '1'])
        ->assertSessionHas('success');

    $a->refresh();
    expect($a->id_kondisi)->toBe($rusak)
        ->and($a->id_lokasi)->toBe($gudang->id)
        ->and($a->sudah_label)->toBeTrue()
        ->and($b->fresh()->statusAset->nama_status)->toBe('Hilang')
        // Selisih tetap terbaca dari data buku saat dicek
        ->and($sensus->fresh()->ringkasan()['kondisi_berubah'])->toBe(1);

    // Hanya bisa diterapkan sekali
    $this->actingAs($user)->post(route('sensus.terapkan', $sensus))->assertSessionHas('error');
});

test('sensus per lokasi hanya mencakup aset di lokasi itu', function () {
    $ruang = Lokasi::create(['nama_lokasi' => 'RUANG RAPAT']);
    $di = buatAset(['register' => '1', 'id_lokasi' => $ruang->id, 'nama_barang' => 'Proyektor']);
    $luar = buatAset(['register' => '2', 'nama_barang' => 'Printer Gudang']);
    $sensus = mulaiSensus(['id_lokasi' => $ruang->id]);
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('sensus.show', $sensus))
        ->assertOk()->assertSee('Proyektor')->assertDontSee('Printer Gudang');
    $this->actingAs($user)->post(route('sensus.catat', [$sensus, $luar]), ['hasil' => 'ditemukan'])
        ->assertNotFound();
});

test('halaman aset menampilkan form sensus yang sedang berjalan', function () {
    $aset = buatAset(['register' => '1']);
    mulaiSensus(['nama' => 'Sensus Semester I']);

    $this->actingAs(User::factory()->create())
        ->get(route('barang.show', $aset))
        ->assertOk()
        ->assertSee('Sensus berjalan: Sensus Semester I');
});

test('berita acara memuat aset yang tidak ditemukan', function () {
    $hilang = buatAset(['register' => '9', 'nama_barang' => 'Kamera DSLR', 'harga' => 8500000]);
    $sensus = mulaiSensus();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('sensus.selesai', $sensus));

    $this->actingAs($user)->get(route('sensus.beritaAcara', $sensus))
        ->assertOk()
        ->assertSeeInOrder(['BERITA ACARA HASIL SENSUS', 'B. Aset Tidak Ditemukan', 'Kamera DSLR', '8.500.000,00']);
});
