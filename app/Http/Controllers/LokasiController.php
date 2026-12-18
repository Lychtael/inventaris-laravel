<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LokasiController extends Controller
{
    /**
     * Menampilkan daftar semua lokasi/ruangan.
     */
    public function index()
    {
        return view('lokasi.index', [
            'lokasi' => Lokasi::with(['bidang', 'penanggungJawab'])->withCount('barang')->orderBy('nama_lokasi', 'asc')->get(),
            'judul' => 'Kelola Lokasi/Ruangan'
        ]);
    }

    /**
     * Menampilkan form untuk membuat lokasi baru.
     */
    public function create()
    {
        return view('lokasi.create', [
            'bidang' => Bidang::with('dinas')->orderBy('nama_bidang', 'asc')->get(),
            'pegawai' => Pegawai::where('aktif', true)->orderBy('nama')->get(),
            'judul' => 'Tambah Lokasi Baru'
        ]);
    }

    /**
     * Menyimpan lokasi baru ke database.
     */
    public function store(Request $request)
    {
        $lokasi = Lokasi::create($this->validasi($request));

        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'TAMBAH',
            'tabel' => 'lokasi',
            'keterangan' => 'Menambah lokasi baru: ' . $lokasi->nama_lokasi
        ]);

        return redirect()->route('lokasi.index')
                         ->with('success', 'Lokasi baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form untuk mengedit lokasi.
     */
    public function edit(Lokasi $lokasi)
    {
        return view('lokasi.edit', [
            'lokasi' => $lokasi,
            'bidang' => Bidang::with('dinas')->orderBy('nama_bidang', 'asc')->get(),
            'pegawai' => Pegawai::where('aktif', true)->orWhere('id', $lokasi->id_penanggung_jawab)->orderBy('nama')->get(),
            'judul' => 'Edit Lokasi'
        ]);
    }

    /**
     * Memperbarui lokasi di database.
     */
    public function update(Request $request, Lokasi $lokasi)
    {
        $lokasi->update($this->validasi($request, $lokasi));

        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'UBAH',
            'tabel' => 'lokasi',
            'keterangan' => 'Mengubah lokasi: ' . $lokasi->nama_lokasi
        ]);

        return redirect()->route('lokasi.index')
                         ->with('success', 'Data lokasi berhasil diubah.');
    }

    /**
     * Menghapus lokasi dari database.
     */
    public function destroy(Lokasi $lokasi)
    {
        if ($lokasi->barang()->count() > 0) {
            return redirect()->route('lokasi.index')
                             ->with('error', 'Gagal: Lokasi ini masih digunakan oleh data aset.');
        }

        $namaLokasi = $lokasi->nama_lokasi;
        $lokasi->delete();

        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'HAPUS',
            'tabel' => 'lokasi',
            'keterangan' => 'Menghapus lokasi: ' . $namaLokasi
        ]);

        return redirect()->route('lokasi.index')
                         ->with('success', 'Lokasi berhasil dihapus.');
    }

    /**
     * Validasi form lokasi. Nama dinormalisasi dulu supaya cek unik
     * menangkap variasi penulisan ("BMD-KORPRI" vs "BMD - KORPRI").
     */
    private function validasi(Request $request, ?Lokasi $lokasi = null): array
    {
        $request->merge(['nama_lokasi' => Lokasi::normalisasiNama($request->input('nama_lokasi'))]);

        return $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:150', Rule::unique('lokasi', 'nama_lokasi')->ignore($lokasi?->id)],
            'kode_lokasi' => 'nullable|string|max:50',
            'id_bidang' => 'nullable|exists:bidang,id',
            'gedung' => 'nullable|string|max:100',
            'lantai' => 'nullable|string|max:20',
            'id_penanggung_jawab' => 'nullable|exists:pegawai,id',
        ]);
    }
}
