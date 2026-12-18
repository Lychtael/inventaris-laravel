<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAsetImport;
use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\JenisBarang;
use App\Models\Kendaraan;
use App\Models\Kondisi;
use App\Models\LogAktivitas;
use App\Models\StatusAset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedDinasId = $user->isAdmin() ? $request->input('id_dinas') : null;
        $selectedBidangId = $selectedDinasId ? $request->input('id_bidang') : null;

        $aset = fn () => Barang::query()
            ->when($selectedDinasId, fn ($q) => $q->where('id_dinas', $selectedDinasId))
            ->when($selectedBidangId, fn ($q) => $q->where('id_bidang', $selectedBidangId));

        // Ringkasan utama
        $ringkasan = $aset()->toBase()
            ->selectRaw('COUNT(*) as unit, COALESCE(SUM(harga), 0) as nilai')
            ->first();

        // Sebaran kondisi berdasarkan kode standar B/KB/RB
        $perKondisi = $aset()->toBase()
            ->join('kondisi', 'barang.id_kondisi', '=', 'kondisi.id')
            ->selectRaw('kondisi.kode, kondisi.nama_kondisi, COUNT(*) as unit, COALESCE(SUM(barang.harga), 0) as nilai')
            ->groupBy('kondisi.kode', 'kondisi.nama_kondisi')
            ->get()
            ->sortBy(fn ($k) => ($i = array_search($k->kode, array_keys(Kondisi::KODE_STANDAR), true)) === false ? 99 : $i)
            ->values();
        $unitKondisi = fn (string $kode) => (int) ($perKondisi->firstWhere('kode', $kode)->unit ?? 0);

        // Sebaran KIB
        $perKib = $aset()->toBase()
            ->selectRaw('kib, COUNT(*) as unit, COALESCE(SUM(harga), 0) as nilai')
            ->groupBy('kib')
            ->orderBy('kib')
            ->get();

        // Perolehan per tahun
        $perTahun = $aset()->toBase()
            ->whereNotNull('tahun_pembelian')
            ->selectRaw('tahun_pembelian as tahun, COUNT(*) as unit, COALESCE(SUM(harga), 0) as nilai')
            ->groupBy('tahun_pembelian')
            ->orderBy('tahun_pembelian')
            ->get();

        // Status yang perlu perhatian
        $idStatus = fn (string $nama) => StatusAset::whereRaw('LOWER(nama_status) = ?', [mb_strtolower($nama)])->value('id');
        $totalDipinjam = ($id = $idStatus('Dipinjam')) ? $aset()->where('id_status_aset', $id)->count() : 0;
        $totalHilang = ($id = $idStatus('Hilang')) ? $aset()->where('id_status_aset', $id)->count() : null;

        // Kendaraan yang STNK-nya sudah lewat atau habis dalam 30 hari
        $stnkPerluDiperpanjang = Kendaraan::stnkPerluDiperpanjang()
            ->whereHas('barang', fn ($q) => $q
                ->when($selectedDinasId, fn ($q) => $q->where('id_dinas', $selectedDinasId))
                ->when($selectedBidangId, fn ($q) => $q->where('id_bidang', $selectedBidangId)))
            ->count();

        // Kelengkapan data: hal-hal yang masih harus dibereskan pengurus barang
        $jenisBelumKlasifikasi = JenisBarang::where('nama_jenis', ProcessAsetImport::JENIS_BELUM_DIKLASIFIKASI)->value('id');
        $kelengkapan = [
            ['label' => 'Tanpa kode barang', 'jumlah' => $aset()->whereNull('kode_barang')->count()],
            ['label' => 'Kode barang belum terverifikasi', 'jumlah' => $aset()->whereHas('referensiKode', fn ($q) => $q->where('terverifikasi', false))->count()],
            ['label' => 'Tanpa lokasi / ruangan', 'jumlah' => $aset()->whereNull('id_lokasi')->count()],
            ['label' => 'Tanpa KIB', 'jumlah' => $aset()->whereNull('kib')->count()],
            ['label' => 'Tanpa pengguna', 'jumlah' => $aset()->whereNull('id_pengguna')->count()],
            ['label' => 'Jenis "' . ProcessAsetImport::JENIS_BELUM_DIKLASIFIKASI . '"', 'jumlah' => $jenisBelumKlasifikasi ? $aset()->where('id_jenis', $jenisBelumKlasifikasi)->count() : 0],
        ];

        $logAktivitas = LogAktivitas::with('pengguna')->latest('dibuat_pada')->take(5)->get();

        $dinasList = Dinas::orderBy('nama_dinas')->get();
        $bidangList = $selectedDinasId
            ? Bidang::where('id_dinas', $selectedDinasId)->orderBy('nama_bidang')->get()
            : collect();

        return view('dashboard', [
            'totalUnit' => (int) $ringkasan->unit,
            'totalNilai' => (float) $ringkasan->nilai,
            'totalBarangBaik' => $unitKondisi('B'),
            'totalKurangBaik' => $unitKondisi('KB'),
            'totalRusakBerat' => $unitKondisi('RB'),
            'totalDipinjam' => $totalDipinjam,
            'totalHilang' => $totalHilang,
            'stnkPerluDiperpanjang' => $stnkPerluDiperpanjang,
            'perKondisi' => $perKondisi,
            'perKib' => $perKib,
            'perTahun' => $perTahun,
            'kelengkapan' => $kelengkapan,
            'logAktivitas' => $logAktivitas,
            'dinasList' => $dinasList,
            'bidangList' => $bidangList,
            'selectedDinasId' => $selectedDinasId,
            'selectedBidangId' => $selectedBidangId,
        ]);
    }
}
