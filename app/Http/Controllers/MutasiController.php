<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KodeBarang;
use App\Models\LogAktivitas;
use App\Models\MutasiBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Mutasi aset ber-dokumen: penghapusan (SK), reklasifikasi kode barang, dan
 * koreksi nilai. Penambahan tercatat otomatis saat aset dibuat lewat form.
 */
class MutasiController extends Controller
{
    /** Jenis yang diinput manual (penambahan otomatis). */
    private const JENIS_MANUAL = [MutasiBarang::PENGHAPUSAN, MutasiBarang::REKLASIFIKASI, MutasiBarang::KOREKSI_NILAI];

    public function index(Request $request)
    {
        $filter = $request->validate([
            'jenis' => 'nullable|in:' . implode(',', array_keys(MutasiBarang::DAFTAR_JENIS)),
            'tahun' => 'nullable|integer|min:1900|max:2100',
            'q' => 'nullable|string|max:100',
        ]);

        $mutasi = MutasiBarang::with(['barang', 'user'])
            ->when($filter['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filter['tahun'] ?? null, fn ($q, $tahun) => $q->whereYear('tanggal', $tahun))
            ->when($filter['q'] ?? null, fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('nomor_dokumen', 'like', "%{$kata}%")
                ->orWhereHas('barang', fn ($b) => $b->where(fn ($x) => $x
                    ->where('nama_barang', 'like', "%{$kata}%")
                    ->orWhere('kode_barang', 'like', "%{$kata}%")))))
            ->latest('tanggal')->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('mutasi.index', ['mutasi' => $mutasi, 'filter' => $filter]);
    }

    public function create(Request $request, Barang $barang)
    {
        $jenis = $request->query('jenis', MutasiBarang::PENGHAPUSAN);
        abort_unless(in_array($jenis, self::JENIS_MANUAL, true), 404);

        return view('mutasi.create', [
            'barang' => $barang->load(['kondisi', 'lokasi', 'referensiKode']),
            'jenis' => $jenis,
            'kode_list' => $jenis === MutasiBarang::REKLASIFIKASI ? KodeBarang::where('level', '>=', 5)->orderBy('kode')->get(['kode', 'uraian']) : collect(),
        ]);
    }

    public function store(Request $request, Barang $barang)
    {
        $jenis = $request->input('jenis');
        abort_unless(in_array($jenis, self::JENIS_MANUAL, true), 404);

        $aturan = [
            'tanggal' => 'required|date|before_or_equal:today',
            'nomor_dokumen' => [$jenis === MutasiBarang::PENGHAPUSAN ? 'required' : 'nullable', 'string', 'max:100'],
            'keterangan' => 'nullable|string|max:2000',
        ];
        $aturan += match ($jenis) {
            MutasiBarang::PENGHAPUSAN => ['alasan' => 'required|string|max:100'],
            MutasiBarang::REKLASIFIKASI => [
                'kode_barang_baru' => ['required', 'string', Rule::exists('kode_barang', 'kode'), Rule::notIn([$barang->kode_barang])],
            ],
            MutasiBarang::KOREKSI_NILAI => ['harga_baru' => 'required|numeric|min:0'],
        };
        $request->merge(['kode_barang_baru' => Barang::formatKodeBarang($request->input('kode_barang_baru'))]);
        $data = $request->validate($aturan, [
            'nomor_dokumen.required' => 'Nomor SK penghapusan wajib diisi.',
            'kode_barang_baru.exists' => 'Kode barang baru belum terdaftar di master Kode Barang.',
            'kode_barang_baru.not_in' => 'Kode barang baru sama dengan kode sekarang.',
        ]);

        if ($jenis === MutasiBarang::PENGHAPUSAN && $barang->peminjaman()->where('status_pinjam', 'Dipinjam')->exists()) {
            return back()->withInput()->with('error', 'Aset sedang dipinjam; kembalikan dulu sebelum dihapuskan.');
        }

        $umum = [
            'tanggal' => $data['tanggal'],
            'nomor_dokumen' => $data['nomor_dokumen'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ];

        $pesan = DB::transaction(function () use ($jenis, $barang, $data, $umum) {
            switch ($jenis) {
                case MutasiBarang::PENGHAPUSAN:
                    MutasiBarang::catat($barang, $jenis, $umum + ['alasan' => $data['alasan'], 'nilai_lama' => $barang->harga ?? 0]);
                    $barang->delete(); // soft delete: tetap ada untuk laporan dan riwayat

                    return "Aset {$barang->nama_barang} ({$barang->kode_barang} / {$barang->register}) dihapuskan dengan SK {$data['nomor_dokumen']}.";

                case MutasiBarang::REKLASIFIKASI:
                    $lama = $barang->only(['kode_barang', 'register', 'kib']);
                    $barang->update([
                        'kode_barang' => $data['kode_barang_baru'],
                        // Register mengikuti urutan kode barang yang baru
                        'register' => Barang::formatRegister((string) Barang::registerBerikutnya($data['kode_barang_baru'])),
                    ]);
                    MutasiBarang::catat($barang, $jenis, $umum + [
                        'data_lama' => $lama,
                        'data_baru' => $barang->only(['kode_barang', 'register', 'kib']),
                    ]);

                    return "Aset direklasifikasi dari {$lama['kode_barang']} / {$lama['register']} menjadi {$barang->kode_barang} / {$barang->register}.";

                case MutasiBarang::KOREKSI_NILAI:
                    $nilaiLama = $barang->harga ?? 0;
                    $barang->update(['harga' => $data['harga_baru']]);
                    MutasiBarang::catat($barang, $jenis, $umum + ['nilai_lama' => $nilaiLama, 'nilai_baru' => $data['harga_baru']]);

                    return 'Nilai aset dikoreksi dari Rp ' . number_format((float) $nilaiLama, 0, ',', '.')
                        . ' menjadi Rp ' . number_format((float) $data['harga_baru'], 0, ',', '.') . '.';
            }
        });

        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'MUTASI',
            'tabel' => 'barang',
            'id_record' => $barang->id,
            'keterangan' => $pesan,
        ]);

        return $jenis === MutasiBarang::PENGHAPUSAN
            ? redirect()->route('mutasi.index', ['jenis' => MutasiBarang::PENGHAPUSAN])->with('success', $pesan)
            : redirect()->route('barang.show', $barang)->with('success', $pesan);
    }
}
