<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\JenisBarangController;
use App\Http\Controllers\SumberBarangController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\DinasController;
use App\Http\Controllers\BidangController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StatusAsetController;
use App\Http\Controllers\KondisiController;
use App\Http\Controllers\KodeBarangController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SensusController;
use App\Http\Controllers\MutasiController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\MasaManfaatController;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // == RUTE UNTUK SEMUA USER (YANG SUDAH LOGIN) ==
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile (bawaan Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Rute Barang
    Route::post('/barang/cari', [BarangController::class, 'cari'])->name('barang.cari');
    Route::get('/barang/export-csv', [BarangController::class, 'exportCsv'])->name('barang.exportCsv');
    Route::get('/barang/import-csv', [BarangController::class, 'importCsvForm'])->name('barang.importCsvForm');
    Route::post('/barang/import-csv', [BarangController::class, 'importCsv'])->name('barang.importCsv');
    Route::resource('barang', BarangController::class);

    // Kendaraan (data tambahan aset alat angkutan)
    Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan.index');
    Route::get('/kendaraan/impor', [KendaraanController::class, 'importForm'])->name('kendaraan.importForm');
    Route::post('/kendaraan/impor', [KendaraanController::class, 'import'])->name('kendaraan.import');
    Route::get('/barang/{barang}/kendaraan', [KendaraanController::class, 'edit'])->name('kendaraan.edit');
    Route::put('/barang/{barang}/kendaraan', [KendaraanController::class, 'update'])->name('kendaraan.update');
    Route::delete('/barang/{barang}/kendaraan', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy');

    // Label QR dan scan aset
    Route::get('/label', [LabelController::class, 'index'])->name('label.index');
    Route::get('/label/cetak', [LabelController::class, 'cetak'])->name('label.cetak');
    Route::post('/label/tandai', [LabelController::class, 'tandai'])->name('label.tandai');
    Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::get('/scan/cari', [ScanController::class, 'cari'])->name('scan.cari');
    Route::get('/aset/{kode}/{register}', [ScanController::class, 'qr'])->name('aset.qr')
        ->where(['kode' => '[0-9.]+', 'register' => '[0-9]+']);

    // Sensus / inventarisasi fisik
    Route::resource('sensus', SensusController::class)->only(['index', 'create', 'store', 'show', 'destroy'])
        ->parameters(['sensus' => 'sensus']);
    Route::get('/sensus/{sensus}/cek/{barang}', [SensusController::class, 'cek'])->name('sensus.cek');
    Route::post('/sensus/{sensus}/catat/{barang}', [SensusController::class, 'catat'])->name('sensus.catat');
    Route::delete('/sensus/{sensus}/catat/{barang}', [SensusController::class, 'batal'])->name('sensus.batal');
    Route::post('/sensus/{sensus}/selesai', [SensusController::class, 'selesai'])->name('sensus.selesai');
    Route::post('/sensus/{sensus}/terapkan', [SensusController::class, 'terapkan'])->name('sensus.terapkan');
    Route::get('/sensus/{sensus}/berita-acara', [SensusController::class, 'beritaAcara'])->name('sensus.beritaAcara');

    // Mutasi aset (penghapusan ber-SK, reklasifikasi, koreksi nilai)
    Route::get('/mutasi', [MutasiController::class, 'index'])->name('mutasi.index');
    Route::get('/barang/{barang}/mutasi', [MutasiController::class, 'create'])->name('mutasi.create');
    Route::post('/barang/{barang}/mutasi', [MutasiController::class, 'store'])->name('mutasi.store');

    // Lampiran foto dan dokumen aset (disk privat)
    Route::post('/barang/{barang}/lampiran', [LampiranController::class, 'store'])->name('lampiran.store');
    Route::get('/lampiran/{lampiran}', [LampiranController::class, 'show'])->name('lampiran.show');
    Route::delete('/lampiran/{lampiran}', [LampiranController::class, 'destroy'])->name('lampiran.destroy');

    // Laporan resmi (Buku Inventaris, KIB, KIR, rekap)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/{jenis}', [LaporanController::class, 'tampil'])->name('laporan.tampil');

    // Rute Peminjaman
    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/create', [PeminjamanController::class, 'create'])->name('peminjaman.create');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::post('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'kembali'])->name('peminjaman.kembali');

    // == RUTE KHUSUS ADMIN (id_peran = 1) ==
    Route::middleware(['cek.peran:1'])->group(function () {

        Route::resource('dinas', DinasController::class);
        Route::resource('bidang', BidangController::class);
        Route::resource('lokasi', LokasiController::class)
            ->except(['show'])
            ->parameters(['lokasi' => 'lokasi']); // cegah singularisasi bahasa Inggris

        // Rute Jenis Barang (CRUD Penuh)
        Route::resource('jenisbarang', JenisBarangController::class);

        // Rute Sumber Barang (CRUD Penuh)
        Route::resource('sumberbarang', SumberBarangController::class);
        
        // Kelola akun (registrasi publik ditutup)
        Route::resource('users', UserController::class)->except(['show']);

        // Status Aset (Tersedia, Dipinjam, Hilang, ...)
        Route::resource('status-aset', StatusAsetController::class)->except(['show']);

        // Master kode barang Permendagri
        Route::get('/kode-barang/impor', [KodeBarangController::class, 'importForm'])->name('kode-barang.importForm');
        Route::post('/kode-barang/impor', [KodeBarangController::class, 'import'])->name('kode-barang.import');
        Route::resource('kode-barang', KodeBarangController::class)->except(['show']);

        // Pegawai (pengguna aset & penanggung jawab ruangan)
        Route::post('/pegawai/{pegawai}/gabung', [PegawaiController::class, 'gabung'])->name('pegawai.gabung');
        Route::resource('pegawai', PegawaiController::class)
            ->except(['show'])
            ->parameters(['pegawai' => 'pegawai']);

        // Masa manfaat per kode barang (penyusutan)
        Route::get('/masa-manfaat', [MasaManfaatController::class, 'index'])->name('masa-manfaat.index');
        Route::post('/masa-manfaat', [MasaManfaatController::class, 'store'])->name('masa-manfaat.store');
        Route::put('/masa-manfaat', [MasaManfaatController::class, 'update'])->name('masa-manfaat.update');
        Route::delete('/masa-manfaat/{masaManfaat}', [MasaManfaatController::class, 'destroy'])->name('masa-manfaat.destroy');

        // Kondisi barang (B / KB / RB)
        Route::resource('kondisi', KondisiController::class)
            ->except(['show'])
            ->parameters(['kondisi' => 'kondisi']);

        Route::get('/log', [LogController::class, 'index'])->name('log.index');

    });
});

require __DIR__.'/auth.php';
