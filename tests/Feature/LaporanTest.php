<?php

use App\Laporan\Tabel;
use App\Models\Pegawai;
use App\Models\User;

test('header bertingkat disusun dari grup kolom', function () {
    $tabel = Tabel::dariKolom([
        ['grup' => 'NOMOR', 'judul' => 'Urut', 'nilai' => fn ($x, $no) => $no],
        ['grup' => 'NOMOR', 'judul' => 'Kode', 'nilai' => fn ($x) => $x['kode']],
        ['judul' => 'Nama', 'nilai' => fn ($x) => $x['nama']],
        ['grup' => 'JUMLAH', 'judul' => 'Barang', 'nilai' => fn () => 1, 'total' => true],
        ['grup' => 'JUMLAH', 'judul' => 'Harga', 'nilai' => fn ($x) => $x['harga'], 'total' => true],
    ], [
        ['kode' => 'A', 'nama' => 'Meja', 'harga' => 100],
        ['kode' => 'B', 'nama' => 'Kursi', 'harga' => 50.5],
    ]);

    expect($tabel->header[0])->toBe([
        Tabel::sel('NOMOR', 2), Tabel::sel('Nama', 1, 2), Tabel::sel('JUMLAH', 2),
    ])
        ->and(array_column($tabel->header[1], 'teks'))->toBe(['Urut', 'Kode', 'Barang', 'Harga'])
        ->and($tabel->baris[1])->toBe([2, 'B', 'Kursi', 1, 50.5])
        ->and($tabel->total)->toBe(['JUMLAH', null, null, 2.0, 150.5])
        ->and($tabel->lebarLabelTotal())->toBe(3);
});

test('buku inventaris tampil dengan aset, total dan penanda tangan', function () {
    buatAset(['register' => '1', 'nama_barang' => 'Televisi', 'harga' => 675000]);
    buatAset(['register' => '2', 'nama_barang' => 'Kulkas', 'harga' => 1000000]);
    $pengurus = Pegawai::create(['nama' => 'Abuy Sobur', 'nip' => '197108012009011002']);

    $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'buku-inventaris', 'id_pengurus' => $pengurus->id, 'tanggal_ttd' => '2024-07-08']))
        ->assertOk()
        ->assertSee('BUKU INVENTARIS')
        ->assertSee('Televisi')
        ->assertSee('000002')
        ->assertSee('1.675.000,00')
        ->assertSee('8 Juli 2024')
        ->assertSee('197108012009011002');
});

test('buku inventaris bisa diunduh sebagai excel', function () {
    buatAset(['register' => '1']);

    $respons = $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'buku-inventaris', 'format' => 'xlsx']));

    $respons->assertOk();
    expect($respons->headers->get('content-disposition'))->toContain('.xlsx')
        ->and($respons->streamedContent())->toStartWith('PK'); // file xlsx = arsip zip
});

test('jenis laporan yang tidak dikenal menghasilkan 404', function () {
    $this->actingAs(User::factory()->create())
        ->get('/laporan/tidak-ada')
        ->assertNotFound();
});

test('laporan KIB memisahkan kartu per KIB dengan kolom masing-masing', function () {
    buatAset(['register' => '1', 'kode_barang' => '1.3.2.05.002.006.002', 'nama_barang' => 'Televisi']);
    buatAset(['register' => '1', 'kode_barang' => '1.3.3.01.001.001.001', 'nama_barang' => 'Gedung Kantor', 'bahan' => 'Beton']);

    $respons = $this->actingAs(User::factory()->create())->get(route('laporan.tampil', ['jenis' => 'kib']));

    $respons->assertOk()
        ->assertSee('KARTU INVENTARIS BARANG (KIB) B - PERALATAN DAN MESIN')
        ->assertSee('KARTU INVENTARIS BARANG (KIB) C - GEDUNG DAN BANGUNAN')
        ->assertSee('Polisi')          // kolom khas KIB B
        ->assertSee('Dokumen Gedung')  // kolom khas KIB C
        ->assertSee('Gedung Kantor');
});

test('laporan KIB dengan filter hanya memuat kartu yang dipilih', function () {
    buatAset(['register' => '1', 'kode_barang' => '1.3.2.05.002.006.002', 'nama_barang' => 'Televisi']);

    $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'kib', 'kib' => 'A']))
        ->assertOk()
        ->assertSee('(KIB) A - TANAH')
        ->assertDontSee('Televisi');
});

test('KIR dibuat per ruangan dengan penanggung jawab ruangan', function () {
    $pj = Pegawai::create(['nama' => 'Asep Rochmansyah', 'nip' => '198001012005011001']);
    $statistik = App\Models\Lokasi::create(['nama_lokasi' => 'STATISTIK - KORPRI', 'id_penanggung_jawab' => $pj->id]);
    $pantry = App\Models\Lokasi::create(['nama_lokasi' => 'PANTRY - KORPRI']);
    buatAset(['register' => '1', 'nama_barang' => 'Sofa', 'id_lokasi' => $statistik->id]);
    buatAset(['register' => '2', 'nama_barang' => 'Dispenser', 'id_lokasi' => $pantry->id]);
    buatAset(['register' => '3', 'nama_barang' => 'Tanpa Ruangan']);

    $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'kir']))
        ->assertOk()
        ->assertSeeInOrder(['PANTRY - KORPRI', 'Dispenser', 'STATISTIK - KORPRI', 'Sofa', 'Penanggung Jawab Ruangan', 'Asep Rochmansyah'])
        ->assertDontSee('Tanpa Ruangan');

    $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'kir', 'id_lokasi' => $statistik->id]))
        ->assertOk()
        ->assertSee('Sofa')
        ->assertDontSee('Dispenser');
});

test('rekapitulasi menjumlahkan unit per kondisi dan nilai', function () {
    $baik = App\Models\Kondisi::where('kode', 'B')->value('id');
    $rusak = App\Models\Kondisi::where('kode', 'RB')->value('id');
    buatAset(['register' => '1', 'kode_barang' => '1.3.2.05.002.006.002', 'id_kondisi' => $baik, 'harga' => 1000]);
    buatAset(['register' => '2', 'kode_barang' => '1.3.2.05.002.006.002', 'id_kondisi' => $rusak, 'harga' => 500]);
    buatAset(['register' => '1', 'kode_barang' => '1.3.3.01.001.001.001', 'id_kondisi' => $baik, 'harga' => 250000]);

    $dokumen = (new App\Laporan\PenyusunLaporan(
        App\Laporan\FilterLaporan::dariRequest(new Illuminate\Http\Request())
    ))->rekap();

    [$perKib] = $dokumen->tabel;
    $kolomJudul = collect($perKib->header[1])->pluck('teks');

    expect(array_column($perKib->baris, 1))->toBe(['B', 'C'])
        ->and(end($perKib->total))->toBe(251500.0)
        ->and($kolomJudul->first())->toBe('Baik (B)')
        // baris KIB B: 1 Baik, 0 KB, 1 RB, total 2 unit
        ->and(array_slice($perKib->baris[0], 3, 3))->toBe([1, 0, 1])
        ->and($perKib->baris[0][count($perKib->baris[0]) - 2])->toBe(2);
});
