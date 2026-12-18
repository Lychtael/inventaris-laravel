<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LampiranBarang;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LampiranController extends Controller
{
    public function store(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'jenis' => 'required|in:' . implode(',', array_keys(LampiranBarang::DAFTAR_JENIS)),
            'berkas' => 'required|array|max:10',
            'berkas.*' => 'file|mimes:' . implode(',', LampiranBarang::EKSTENSI) . '|max:' . LampiranBarang::MAKS_KB,
            'keterangan' => 'nullable|string|max:255',
        ], [
            'berkas.*.mimes' => 'Berkas harus berupa gambar (JPG/PNG/WEBP) atau PDF.',
            'berkas.*.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        foreach ($request->file('berkas') as $berkas) {
            $lampiran = LampiranBarang::create([
                'id_barang' => $barang->id,
                'jenis' => $data['jenis'],
                'nama_asli' => mb_substr($berkas->getClientOriginalName(), 0, 255),
                'path' => $berkas->store(LampiranBarang::FOLDER . '/' . $barang->id, LampiranBarang::DISK),
                'mime' => $berkas->getMimeType(),
                'ukuran' => $berkas->getSize(),
                'keterangan' => $data['keterangan'] ?? null,
                'id_user' => auth()->id(),
            ]);
        }

        LogAktivitas::create([
            'aksi' => 'TAMBAH',
            'tabel' => 'barang',
            'id_record' => $barang->id,
            'keterangan' => 'Menambah ' . count($request->file('berkas')) . ' lampiran (' . $lampiran->nama_jenis . ') untuk aset '
                . $barang->nama_barang . ' (' . ($barang->kode_barang ?? '-') . ' / ' . ($barang->register ?? '-') . ')',
        ]);

        return redirect()->route('barang.show', $barang)->with('success', 'Lampiran berhasil diunggah.');
    }

    /** Tampilkan (gambar/PDF di browser) atau unduh berkas lampiran. */
    public function show(Request $request, LampiranBarang $lampiran)
    {
        abort_unless(Storage::disk(LampiranBarang::DISK)->exists($lampiran->path), 404, 'Berkas tidak ditemukan.');

        $disk = Storage::disk(LampiranBarang::DISK);

        return $request->boolean('unduh')
            ? $disk->download($lampiran->path, $lampiran->nama_asli)
            : $disk->response($lampiran->path, $lampiran->nama_asli, [
                'Content-Type' => $lampiran->mime ?? 'application/octet-stream',
                'Cache-Control' => 'private, max-age=3600',
            ]);
    }

    public function destroy(LampiranBarang $lampiran)
    {
        $barang = $lampiran->barang;
        $lampiran->delete();

        LogAktivitas::create([
            'aksi' => 'HAPUS',
            'tabel' => 'barang',
            'id_record' => $lampiran->id_barang,
            'keterangan' => "Menghapus lampiran {$lampiran->nama_asli} ({$lampiran->nama_jenis}) dari aset {$barang?->nama_barang}",
        ]);

        return redirect()->route('barang.show', $lampiran->id_barang)->with('success', 'Lampiran dihapus.');
    }
}
