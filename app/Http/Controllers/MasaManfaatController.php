<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\MasaManfaat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Master masa manfaat per awalan kode barang (dasar penyusutan). */
class MasaManfaatController extends Controller
{
    public function index()
    {
        return view('masa-manfaat.index', [
            'daftar' => MasaManfaat::orderBy('kode_awalan')->get(),
            'cadangan_kib' => config('inventaris.masa_manfaat_kib'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['kode_awalan' => trim((string) $request->input('kode_awalan'), " .\t")]);
        $data = $request->validate([
            'kode_awalan' => ['required', 'string', 'max:50', 'regex:/^\d+(\.\d+)*$/', Rule::unique('masa_manfaat', 'kode_awalan')],
            'uraian' => 'required|string|max:255',
            'tahun' => 'required|integer|min:0|max:100',
        ], ['kode_awalan.regex' => 'Awalan kode berupa angka dipisah titik, mis. 1.3.2.10']);

        MasaManfaat::create($data);
        $this->catatLog("Menambah masa manfaat {$data['kode_awalan']} ({$data['uraian']}): {$data['tahun']} tahun");

        return back()->with('success', 'Masa manfaat ditambahkan.');
    }

    /** Simpan sekaligus semua isian tahun/uraian yang diubah di tabel. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'baris' => 'required|array',
            'baris.*.uraian' => 'required|string|max:255',
            'baris.*.tahun' => 'required|integer|min:0|max:100',
        ]);

        $berubah = [];
        foreach (MasaManfaat::whereIn('id', array_keys($data['baris']))->get() as $item) {
            $item->fill($data['baris'][$item->id]);
            if ($item->isDirty()) {
                $berubah[] = "{$item->kode_awalan}: " . ($item->isDirty('tahun') ? "{$item->getOriginal('tahun')} -> {$item->tahun} tahun" : 'uraian');
                $item->save();
            }
        }

        if ($berubah) {
            $this->catatLog("Mengubah masa manfaat:\n" . implode("\n", $berubah));
        }

        return back()->with('success', $berubah ? count($berubah) . ' masa manfaat diperbarui.' : 'Tidak ada perubahan.');
    }

    public function destroy(MasaManfaat $masaManfaat)
    {
        $masaManfaat->delete();
        $this->catatLog("Menghapus masa manfaat {$masaManfaat->kode_awalan} ({$masaManfaat->uraian})");

        return back()->with('success', 'Masa manfaat dihapus.');
    }

    private function catatLog(string $keterangan): void
    {
        LogAktivitas::create(['aksi' => 'UBAH', 'tabel' => 'masa_manfaat', 'keterangan' => $keterangan]);
    }
}
