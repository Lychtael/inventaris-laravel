<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;

/**
 * Membuka aset dari QR label: lewat kamera HP (QR berisi alamat halaman ini)
 * atau lewat halaman scan di aplikasi.
 */
class ScanController extends Controller
{
    public function index()
    {
        return view('scan.index');
    }

    /** Tujuan QR label: /aset/{kode barang}/{register}. */
    public function qr(string $kode, string $register)
    {
        $barang = Barang::withTrashed()
            ->where('kode_barang', Barang::formatKodeBarang($kode))
            ->where('register', Barang::formatRegister($register))
            ->first();

        if (! $barang) {
            return redirect()->route('scan.index')
                ->with('error', "Aset dengan kode {$kode} register {$register} tidak ditemukan.");
        }
        if ($barang->trashed()) {
            return redirect()->route('scan.index')
                ->with('error', "Aset {$barang->nama_barang} ({$kode} / {$register}) sudah dihapus dari daftar aset.");
        }

        return redirect()->route('barang.show', $barang);
    }

    /**
     * Pencarian manual atau hasil scan di aplikasi: menerima alamat QR utuh,
     * atau "kode barang / register" (mis. 1.3.2.05.002.006.002 / 000001).
     */
    public function cari(Request $request)
    {
        $teks = trim((string) $request->input('q'));

        if (preg_match('#/aset/([\d.]+)/(\d+)/?$#', $teks, $m)
            || preg_match('#^([\d.]+)\s*[/ ]\s*(\d+)$#', $teks, $m)) {
            return $this->qr($m[1], $m[2]);
        }
        if (preg_match('#/barang/(\d+)/?$#', $teks, $m)) {
            return redirect()->route('barang.show', (int) $m[1]);
        }

        return redirect()->route('scan.index')->withInput()
            ->with('error', 'Format tidak dikenali. Scan QR label aset, atau ketik "kode barang / register".');
    }
}
