<?php

namespace App\Http\Controllers;

use App\Laporan\EksporExcel;
use App\Laporan\FilterLaporan;
use App\Laporan\PenyusunLaporan;
use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /** Halaman pilih jenis laporan, filter, dan penanda tangan. */
    public function index()
    {
        return view('laporan.index', [
            'jenis_laporan' => PenyusunLaporan::JENIS,
            'dinas_list' => Dinas::orderBy('nama_dinas')->get(),
            'bidang_list' => Bidang::orderBy('nama_bidang')->get(),
            'lokasi_list' => Lokasi::orderBy('nama_lokasi')->get(),
            'pegawai_list' => Pegawai::where('aktif', true)->orderBy('nama')->get(),
            'daftar_kib' => Barang::DAFTAR_KIB,
        ]);
    }

    /**
     * Tampilkan laporan siap cetak, atau unduh sebagai Excel bila format=xlsx.
     */
    public function tampil(Request $request, string $jenis)
    {
        abort_unless(array_key_exists($jenis, PenyusunLaporan::JENIS), 404);

        $filter = FilterLaporan::dariRequest($request);
        $dokumen = (new PenyusunLaporan($filter))->susun($jenis);

        if ($request->input('format') === 'xlsx') {
            $namaFile = str($jenis)->replace('-', '_')->upper() . '_' . now()->format('Ymd_His');

            return EksporExcel::unduh($dokumen, $namaFile, $filter->kertas);
        }

        return view('laporan.cetak', [
            'dokumen' => $dokumen,
            'judul_halaman' => PenyusunLaporan::JENIS[$jenis],
            'kertas' => $filter->kertas,
            'url_excel' => route('laporan.tampil', ['jenis' => $jenis] + FilterLaporan::parameterDari($request) + ['format' => 'xlsx']),
        ]);
    }
}
