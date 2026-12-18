<?php

namespace App\Http\Controllers;

use App\Models\KodeBarang;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Master kode barang Permendagri 108/2016 (khusus admin).
 */
class KodeBarangController extends Controller
{
    public function index(Request $request)
    {
        $query = KodeBarang::withCount('barang')->orderBy('kode');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('kode', 'LIKE', "{$q}%")->orWhere('uraian', 'LIKE', "%{$q}%"));
        }
        if ($request->input('status') === 'belum') {
            $query->where('terverifikasi', false);
        }

        return view('kode-barang.index', [
            'kode' => $query->paginate(50)->withQueryString(),
            'jumlahBelumVerifikasi' => KodeBarang::where('terverifikasi', false)->count(),
            'judul' => 'Master Kode Barang'
        ]);
    }

    public function create()
    {
        return view('kode-barang.create', ['judul' => 'Tambah Kode Barang']);
    }

    public function store(Request $request)
    {
        $kode = KodeBarang::create($this->validasi($request) + ['terverifikasi' => true]);

        $this->catatLog('TAMBAH', 'Menambah kode barang: ' . $kode->kode . ' - ' . $kode->uraian);

        return redirect()->route('kode-barang.index', ['q' => $kode->kode])
                         ->with('success', 'Kode barang berhasil ditambahkan.');
    }

    public function edit(KodeBarang $kodeBarang)
    {
        return view('kode-barang.edit', [
            'kodeBarang' => $kodeBarang,
            'dipakai' => $kodeBarang->barang()->withTrashed()->exists(),
            'judul' => 'Edit Kode Barang'
        ]);
    }

    public function update(Request $request, KodeBarang $kodeBarang)
    {
        $validated = $this->validasi($request, $kodeBarang);

        // Kode yang sudah dipakai aset tidak boleh diganti (aset merujuk ke kode ini)
        if ($validated['kode'] !== $kodeBarang->kode && $kodeBarang->barang()->withTrashed()->exists()) {
            return back()->withInput()
                         ->with('error', 'Kode ini sudah dipakai aset, jadi kodenya tidak bisa diganti. Uraian tetap bisa diubah.');
        }

        // Disimpan admin = sudah dicek terhadap daftar resmi
        $kodeBarang->update($validated + ['terverifikasi' => true]);

        $this->catatLog('UBAH', 'Mengubah kode barang: ' . $kodeBarang->kode . ' - ' . $kodeBarang->uraian);

        return redirect()->route('kode-barang.index', ['q' => $kodeBarang->kode])
                         ->with('success', 'Kode barang berhasil diubah.');
    }

    public function destroy(KodeBarang $kodeBarang)
    {
        if ($kodeBarang->barang()->withTrashed()->exists()) {
            return redirect()->route('kode-barang.index')
                             ->with('error', 'Gagal: Kode ini masih dipakai oleh data aset.');
        }

        $label = $kodeBarang->kode . ' - ' . $kodeBarang->uraian;
        $kodeBarang->delete();

        $this->catatLog('HAPUS', 'Menghapus kode barang: ' . $label);

        return redirect()->route('kode-barang.index')
                         ->with('success', 'Kode barang berhasil dihapus.');
    }

    public function importForm()
    {
        return view('kode-barang.import', ['judul' => 'Impor Daftar Kode Barang']);
    }

    /**
     * Impor daftar kode resmi. Tiap baris: sel pertama yang berformat kode
     * (1.3.2.05...) dianggap kode, sel teks berikutnya dianggap uraian.
     * Kode yang sudah ada diperbarui uraiannya dan ditandai terverifikasi.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:20480',
        ]);

        try {
            $baris = IOFactory::load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca file kode barang', ['error' => $e->getMessage()]);
            return back()->with('error', 'File tidak bisa dibaca. Pastikan formatnya CSV, XLS, atau XLSX.');
        }

        $baru = 0;
        $diperbarui = 0;

        DB::transaction(function () use ($baris, &$baru, &$diperbarui) {
            foreach ($baris as $sel) {
                [$kode, $uraian] = $this->ambilKodeDanUraian($sel);
                if ($kode === null) {
                    continue;
                }

                $ada = KodeBarang::where('kode', $kode)->first();
                if ($ada) {
                    $ada->update(['uraian' => $uraian, 'terverifikasi' => true]);
                    $diperbarui++;
                } else {
                    KodeBarang::create(['kode' => $kode, 'uraian' => $uraian, 'terverifikasi' => true]);
                    $baru++;
                }
            }
        });

        $this->catatLog('IMPORT', "Impor daftar kode barang: {$baru} kode baru, {$diperbarui} diperbarui.");

        return redirect()->route('kode-barang.index')
                         ->with('success', "Impor selesai: {$baru} kode baru, {$diperbarui} kode diperbarui.");
    }

    /** @return array{0: ?string, 1: ?string} */
    private function ambilKodeDanUraian(array $sel): array
    {
        $sel = array_values(array_filter(
            array_map(fn ($v) => is_string($v) ? trim($v) : $v, $sel),
            fn ($v) => $v !== null && $v !== ''
        ));

        foreach ($sel as $i => $nilai) {
            $kode = KodeBarang::normalisasi((string) $nilai);
            if (! KodeBarang::formatValid($kode) || ! str_contains($kode, '.')) {
                continue; // kode satu segmen ("1") terlalu mirip nomor urut; lewati
            }

            foreach (array_slice($sel, $i + 1) as $berikut) {
                if (is_string($berikut) && ! is_numeric($berikut)) {
                    return [$kode, mb_substr($berikut, 0, 255)];
                }
            }

            return [null, null];
        }

        return [null, null];
    }

    private function validasi(Request $request, ?KodeBarang $kodeBarang = null): array
    {
        $request->merge(['kode' => KodeBarang::normalisasi($request->input('kode'))]);

        return $request->validate([
            'kode' => ['required', 'string', 'max:50', 'regex:' . KodeBarang::POLA_KODE,
                Rule::unique('kode_barang', 'kode')->ignore($kodeBarang?->id)],
            'uraian' => 'required|string|max:255',
        ], [
            'kode.regex' => 'Format kode harus angka dipisah titik, maksimal 7 segmen (contoh: 1.3.2.05.002.006.002).',
        ]);
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'kode_barang',
            'keterangan' => $keterangan,
        ]);
    }
}
