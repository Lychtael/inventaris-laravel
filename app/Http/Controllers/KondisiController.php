<?php

namespace App\Http\Controllers;

use App\Models\Kondisi;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KondisiController extends Controller
{
    public function index()
    {
        return view('kondisi.index', [
            'kondisi' => Kondisi::withCount('barang')->orderBy('id', 'asc')->get(),
            'judul' => 'Kelola Kondisi Barang'
        ]);
    }

    public function create()
    {
        return view('kondisi.create', ['judul' => 'Tambah Kondisi Baru']);
    }

    public function store(Request $request)
    {
        $kondisi = Kondisi::create($this->validasi($request));

        $this->catatLog('TAMBAH', 'Menambah kondisi baru: ' . $kondisi->label);

        return redirect()->route('kondisi.index')
                         ->with('success', 'Kondisi baru berhasil ditambahkan.');
    }

    public function edit(Kondisi $kondisi)
    {
        return view('kondisi.edit', [
            'kondisi' => $kondisi,
            'judul' => 'Edit Kondisi'
        ]);
    }

    public function update(Request $request, Kondisi $kondisi)
    {
        $kondisi->update($this->validasi($request, $kondisi));

        $this->catatLog('UBAH', 'Mengubah kondisi: ' . $kondisi->label);

        return redirect()->route('kondisi.index')
                         ->with('success', 'Data kondisi berhasil diubah.');
    }

    public function destroy(Kondisi $kondisi)
    {
        if ($kondisi->barang()->withTrashed()->count() > 0) {
            return redirect()->route('kondisi.index')
                             ->with('error', 'Gagal: Kondisi ini masih digunakan oleh data aset.');
        }

        $label = $kondisi->label;
        $kondisi->delete();

        $this->catatLog('HAPUS', 'Menghapus kondisi: ' . $label);

        return redirect()->route('kondisi.index')
                         ->with('success', 'Kondisi berhasil dihapus.');
    }

    private function validasi(Request $request, ?Kondisi $kondisi = null): array
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode'))) ?: null]);

        return $request->validate([
            // Kode singkat dipakai di cetak Buku Inventaris (B / KB / RB)
            'kode' => ['nullable', 'string', 'max:10', 'alpha', Rule::unique('kondisi', 'kode')->ignore($kondisi?->id)],
            'nama_kondisi' => ['required', 'string', 'max:50', Rule::unique('kondisi', 'nama_kondisi')->ignore($kondisi?->id)],
        ]);
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'kondisi',
            'keterangan' => $keterangan,
        ]);
    }
}
