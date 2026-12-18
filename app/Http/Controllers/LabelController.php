<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Cetak label aset (2 kolom, A4/F4) dengan QR yang mengarah ke halaman aset,
 * dan penandaan aset yang labelnya sudah ditempel.
 */
class LabelController extends Controller
{
    /** Batas label per cetak agar halaman tetap ringan di browser. */
    public const MAKS_LABEL = 1000;

    public function index()
    {
        return view('label.index', [
            'dinas_list' => Dinas::orderBy('nama_dinas')->get(),
            'bidang_list' => Bidang::orderBy('nama_bidang')->get(),
            'lokasi_list' => Lokasi::orderBy('nama_lokasi')->get(),
            'daftar_kib' => Barang::DAFTAR_KIB,
        ]);
    }

    public function cetak(Request $request)
    {
        $data = $request->validate([
            'id_dinas' => 'nullable|exists:dinas,id',
            'id_bidang' => 'nullable|exists:bidang,id',
            'id_lokasi' => 'nullable|exists:lokasi,id',
            'kib' => 'nullable|in:' . implode(',', array_keys(Barang::DAFTAR_KIB)),
            'status_label' => 'nullable|in:belum,sudah,semua',
            'kertas' => 'nullable|in:A4,F4',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $query = Barang::with(['dinas', 'lokasi'])
            ->when($data['ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($data['id_dinas'] ?? null, fn ($q, $id) => $q->where('id_dinas', $id))
            ->when($data['id_bidang'] ?? null, fn ($q, $id) => $q->where('id_bidang', $id))
            ->when($data['id_lokasi'] ?? null, fn ($q, $id) => $q->where('id_lokasi', $id))
            ->when($data['kib'] ?? null, fn ($q, $kib) => $q->where('kib', $kib))
            ->when(($data['status_label'] ?? 'semua') !== 'semua', fn ($q) => $q->where('sudah_label', $data['status_label'] === 'sudah'))
            ->orderBy('kode_barang')->orderBy('register')->orderBy('id');

        $jumlah = (clone $query)->count();
        if ($jumlah > self::MAKS_LABEL) {
            return redirect()->route('label.index')->withInput()
                ->with('error', "Ada {$jumlah} aset sesuai filter; maksimal " . self::MAKS_LABEL . ' label sekali cetak. Persempit filter (mis. per lokasi atau KIB).');
        }

        return view('label.cetak', [
            'barang' => $query->get(),
            'kertas' => $data['kertas'] ?? 'A4',
        ]);
    }

    /** Tandai aset yang labelnya sudah dicetak dan ditempel. */
    public function tandai(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|max:' . self::MAKS_LABEL,
            'ids.*' => 'integer|exists:barang,id',
        ]);

        $jumlah = Barang::whereIn('id', $data['ids'])
            ->update(['sudah_label' => true, 'tanggal_label' => now()->toDateString()]);

        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'UPDATE',
            'tabel' => 'barang',
            'keterangan' => "Menandai {$jumlah} aset sudah dilabel.",
        ]);

        return redirect()->route('label.index')->with('success', "{$jumlah} aset ditandai sudah dilabel.");
    }
}
