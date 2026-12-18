<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\SumberBarang;
use App\Models\Kondisi;
use App\Models\Dinas; // <-- BARU
use App\Models\Bidang; // <-- BARU
use App\Models\StatusAset;
use App\Models\Lokasi;
use App\Models\KodeBarang;
use App\Models\Pegawai;
use App\Models\Sensus;
use App\Models\MutasiBarang;
use App\Models\Scopes\BatasDinas;
use App\Penyusutan\Penyusutan;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Jobs\ProcessAsetImport; 
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangController extends Controller
{
    /**
     * Menampilkan daftar ASET (logika baru)
     */
    public function index(Request $request)
    {
        $limit = $request->get('limit', 25);
        
        // Eager load semua relasi baru
        $query = Barang::with(['dinas', 'bidang', 'jenis', 'sumber', 'kondisi', 'statusAset', 'lokasi', 'pengguna']);

        // Filter Multi-Dinas
        if ($request->filled('id_dinas')) {
            $query->where('id_dinas', $request->id_dinas);
        }
        if ($request->filled('id_bidang')) {
            $query->where('id_bidang', $request->id_bidang);
        }
        if ($request->filled('id_lokasi')) {
            $query->where('id_lokasi', $request->id_lokasi);
        }
        if ($request->filled('kib')) {
            $query->where('kib', $request->kib);
        }
        
        $barang = $query->orderBy('id', 'desc')->paginate($limit)->withQueryString();
        
        // Ambil semua data master untuk filter
        $dinas_list = Dinas::orderBy('nama_dinas', 'asc')->get();
        $bidang_list = Bidang::orderBy('nama_bidang', 'asc')->get();
        // (Kita bisa buat $bidang_list dinamis nanti)

        return view('barang.index', [
            'barang' => $barang,
            'dinas_list' => $dinas_list,
            'bidang_list' => $bidang_list,
            'lokasi_list' => Lokasi::orderBy('nama_lokasi', 'asc')->get(),
            'current_filters' => $request->only(['id_dinas', 'id_bidang', 'id_lokasi', 'kib']),
            'judul' => 'Daftar Aset Barang'
        ]);
    }

    /**
     * Menampilkan form untuk menambah ASET baru.
     */
    public function create()
    {
        // Ambil semua data master untuk dropdown form
        $data = [
            'dinas' => Dinas::orderBy('nama_dinas', 'asc')->get(),
            'bidang' => Bidang::orderBy('nama_bidang', 'asc')->get(),
            'jenis' => JenisBarang::orderBy('nama_jenis', 'asc')->get(),
            'sumber' => SumberBarang::orderBy('nama_sumber', 'asc')->get(),
            'kondisi' => Kondisi::orderBy('nama_kondisi', 'asc')->get(),
            'status_aset' => StatusAset::orderBy('nama_status', 'asc')->get(),
            'lokasi' => Lokasi::orderBy('nama_lokasi', 'asc')->get(),
            'pegawai' => Pegawai::where('aktif', true)->orderBy('nama')->get(),
            'kode_list' => KodeBarang::orderBy('kode')->get(['kode', 'uraian']),
            'judul' => 'Tambah Aset Baru'
        ];
        
        return view('barang.create', $data);
    }

    /**
     * Menyimpan ASET baru ke database (logika FINAL).
     */
    public function store(Request $request)
    {
        $request->merge(['kode_barang' => Barang::formatKodeBarang($request->input('kode_barang'))]);

        $validated = $request->validate($this->aturanValidasi() + [
            // Register boleh tunggal ("000124") atau rentang ("000124 s/d 000128")
            'register' => 'nullable|string|max:30',
            'jumlah' => 'nullable|integer|min:1|max:500',
        ], $this->pesanValidasi());

        $jumlah = (int) ($validated['jumlah'] ?? 1);
        unset($validated['jumlah']);

        $kode = Barang::formatKodeBarang($validated['kode_barang'] ?? null);
        $daftarRegister = $this->susunDaftarRegister($validated['register'] ?? null, $jumlah, $kode);

        if ($kode !== null) {
            $sudahAda = Barang::withoutGlobalScope(BatasDinas::class)->withTrashed()->where('kode_barang', $kode)
                ->whereIn('register', array_filter($daftarRegister))
                ->orderBy('register')
                ->pluck('register');

            if ($sudahAda->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'register' => 'Register sudah dipakai untuk kode barang ' . $kode . ': '
                        . $sudahAda->take(10)->implode(', ') . ($sudahAda->count() > 10 ? ', ...' : ''),
                ]);
            }
        }

        $dibuat = DB::transaction(function () use ($validated, $daftarRegister) {
            return collect($daftarRegister)->map(
                function ($register) use ($validated) {
                    $barang = Barang::create(['register' => $register] + $validated);
                    MutasiBarang::catat($barang, MutasiBarang::PENAMBAHAN, ['nilai_baru' => $barang->harga ?? 0]);

                    return $barang;
                }
            );
        });

        $pertama = $dibuat->first();
        $rentang = $dibuat->count() > 1
            ? $pertama->register . ' s/d ' . $dibuat->last()->register
            : $pertama->register;

        // -- LOGGING --
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => 'TAMBAH',
            'tabel' => 'barang',
            'keterangan' => 'Menambah ' . $dibuat->count() . ' unit aset baru: ' . $pertama->nama_barang . ' (Reg: ' . $rentang . ')'
        ]);

        return redirect()->route('barang.index')
                         ->with('success', $dibuat->count() . ' unit aset berhasil ditambahkan.');
    }

    private function pesanValidasi(): array
    {
        return [
            'kode_barang.exists' => 'Kode barang belum terdaftar di master Kode Barang. Periksa ketikan, atau minta admin menambahkannya.',
        ];
    }

    /**
     * Aturan validasi yang sama untuk tambah & ubah aset (tanpa register).
     */
    private function aturanValidasi(): array
    {
        return BatasDinas::aturanDinas() + [
            // Grup 1: Relasi (Dropdown)
            'id_jenis' => 'required|exists:jenis_barang,id',
            'id_sumber' => 'required|exists:sumber_barang,id',
            'id_kondisi' => 'required|exists:kondisi,id',
            'id_status_aset' => 'required|exists:status_aset,id',
            'id_lokasi' => 'nullable|exists:lokasi,id',

            // Grup 2: Data Teks (Manual)
            'nama_barang' => 'required|string|max:255',
            // Harus terdaftar di master Kode Barang (mencegah salah ketik kode)
            'kode_barang' => ['nullable', 'string', 'max:50', Rule::exists('kode_barang', 'kode')],
            // Diisi otomatis dari kode barang; pilihan manual hanya dipakai bila kode tidak dikenali
            'kib' => ['nullable', Rule::in(array_keys(Barang::DAFTAR_KIB))],
            'merk_type' => 'nullable|string|max:100',
            'nomor_spek' => 'nullable|string|max:100',
            'bahan' => 'nullable|string|max:100',
            'ukuran' => 'nullable|string|max:100',
            'satuan' => 'nullable|string|max:50',
            'id_pengguna' => 'nullable|exists:pegawai,id',
            'keterangan' => 'nullable|string',

            // Grup 3: Data Angka (Manual) - harga = harga satuan per unit
            'tahun_pembelian' => 'nullable|integer|min:1900|max:'.(date('Y') + 1),
            'harga' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Tentukan register tiap unit yang akan dibuat.
     * - rentang "000124 s/d 000128" -> 5 unit, jumlah diabaikan
     * - register awal + jumlah N    -> N register berurutan
     * - kosong + ada kode barang    -> lanjut dari register terakhir kode itu
     * - kosong tanpa kode barang    -> register dibiarkan kosong
     */
    private function susunDaftarRegister(?string $register, int $jumlah, ?string $kode): array
    {
        if (blank($register) || trim($register) === '-') {
            if ($kode === null) {
                return array_fill(0, $jumlah, null);
            }
            $awal = Barang::registerBerikutnya($kode);
            $akhir = $awal + $jumlah - 1;
        } else {
            $rentang = Barang::parseRentangRegister($register);

            if ($rentang === null) {
                if ($jumlah > 1) {
                    throw ValidationException::withMessages([
                        'register' => 'Untuk lebih dari 1 unit, register harus berupa angka (contoh: 000124) atau rentang (contoh: 000124 s/d 000128).',
                    ]);
                }
                return [Barang::formatRegister($register)];
            }

            [$awal, $akhir] = $rentang;
            if ($awal === $akhir) {
                $akhir = $awal + $jumlah - 1;
            }
        }

        if ($akhir - $awal + 1 > 500) {
            throw ValidationException::withMessages(['register' => 'Maksimal 500 unit sekali input.']);
        }

        return array_map(fn ($n) => Barang::formatRegister((string) $n), range($awal, $akhir));
    }

    /**
     * Menampilkan detail satu ASET.
     */
    public function show(Barang $barang)
    {
        // Load semua relasi
        $barang->load(['dinas', 'bidang', 'jenis', 'sumber', 'kondisi', 'statusAset', 'lokasi', 'pengguna', 'referensiKode',
            'riwayatPengguna.pegawai', 'riwayatPengguna.lokasi', 'mutasi.user', 'lampiran.user']);
        // Sensus yang sedang berjalan dan mencakup aset ini: bisa langsung dicatat dari sini (alur scan QR)
        $sensusAktif = Sensus::where('status', Sensus::BERJALAN)->get()
            ->filter(fn (Sensus $s) => $s->mencakup($barang))
            ->each(fn (Sensus $s) => $s->setRelation('detailAset', $s->detail()->where('id_barang', $barang->id)->first()));

        return view('barang.detail', [
            'barang' => $barang,
            'judul' => 'Detail Aset',
            'sensus_aktif' => $sensusAktif,
            'kondisi_list' => $sensusAktif->isNotEmpty() ? Kondisi::orderBy('id')->get() : collect(),
            'lokasi_list' => $sensusAktif->isNotEmpty() ? Lokasi::orderBy('nama_lokasi')->get() : collect(),
            'penyusutan' => (new Penyusutan())->hitung($barang, now()->year),
            'riwayat_perubahan' => LogAktivitas::with('pengguna')
                ->where('tabel', 'barang')->where('id_record', $barang->id)
                ->latest('dibuat_pada')->latest('id')->limit(20)->get(),
        ]);
    }

    /**
     * Menampilkan form untuk mengedit ASET.
     */
    public function edit(Barang $barang)
    {
        // Ambil semua data master untuk dropdown form
        $data = [
            'barang' => $barang,
            'dinas' => Dinas::orderBy('nama_dinas', 'asc')->get(),
            'bidang' => Bidang::orderBy('nama_bidang', 'asc')->get(),
            'jenis' => JenisBarang::orderBy('nama_jenis', 'asc')->get(),
            'sumber' => SumberBarang::orderBy('nama_sumber', 'asc')->get(),
            'kondisi' => Kondisi::orderBy('nama_kondisi', 'asc')->get(),
            'status_aset' => StatusAset::orderBy('nama_status', 'asc')->get(),
            'lokasi' => Lokasi::orderBy('nama_lokasi', 'asc')->get(),
            'pegawai' => Pegawai::where('aktif', true)->orWhere('id', $barang->id_pengguna)->orderBy('nama')->get(),
            'kode_list' => KodeBarang::orderBy('kode')->get(['kode', 'uraian']),
            'judul' => 'Edit Aset'
        ];
        
        return view('barang.edit', $data);
    }

    /**
     * Memperbarui data ASET di database (logika FINAL).
     */
    public function update(Request $request, Barang $barang)
    {
        // Rapikan dulu supaya cek unik membandingkan format yang sama ("124" = "000124")
        $kode = Barang::formatKodeBarang($request->input('kode_barang'));
        $register = Barang::formatRegister($request->input('register'));
        if ($register === null && $kode !== null) {
            $register = Barang::formatRegister((string) Barang::registerBerikutnya($kode));
        }
        $request->merge(['kode_barang' => $kode, 'register' => $register]);

        $validated = $request->validate($this->aturanValidasi() + [
            // Unik per kode barang (tanpa kode barang tidak dicek, sama seperti unique index DB)
            'register' => array_filter([
                'nullable', 'string', 'max:30',
                $kode === null ? null : Rule::unique('barang', 'register')
                    ->where(fn ($q) => $q->where('kode_barang', $kode))
                    ->ignore($barang->id),
            ]),
        ], $this->pesanValidasi() + [
            'register.unique' => 'Register ini sudah dipakai aset lain dengan kode barang yang sama.',
        ]);

        $lama = $barang->only(['kode_barang', 'register', 'kib', 'harga']);
        DB::transaction(function () use ($barang, $validated, $lama) {
            $barang->update($validated);

            // Perubahan kode barang dan harga lewat form tercatat sebagai mutasi
            // (tanpa nomor SK; untuk yang ber-SK gunakan menu Mutasi di halaman aset)
            if ($barang->wasChanged('kode_barang')) {
                MutasiBarang::catat($barang, MutasiBarang::REKLASIFIKASI, [
                    'data_lama' => Arr::only($lama, ['kode_barang', 'register', 'kib']),
                    'data_baru' => $barang->only(['kode_barang', 'register', 'kib']),
                    'keterangan' => 'Diubah lewat form aset',
                ]);
            }
            if ($barang->wasChanged('harga')) {
                MutasiBarang::catat($barang, MutasiBarang::KOREKSI_NILAI, [
                    'nilai_lama' => $lama['harga'] ?? 0,
                    'nilai_baru' => $barang->harga ?? 0,
                    'keterangan' => 'Diubah lewat form aset',
                ]);
            }
        });

        // Log perubahan (nilai lama/baru) dicatat otomatis oleh event model Barang

        return redirect()->route('barang.index')
                         ->with('success', 'Data Aset berhasil diubah.');
    }

    /**
     * Menghapus data ASET dari database.
     */
    public function destroy(Barang $barang)
    {
        $namaBarang = $barang->nama_barang . ' (Reg: ' . $barang->register . ')';
        
        try {
            // Cek dulu apakah barang sedang dipinjam
            if ($barang->peminjaman()->where('status_pinjam', 'Dipinjam')->count() > 0) {
                 return redirect()->route('barang.index')
                             ->with('error', 'Gagal: Aset ini sedang dalam status dipinjam.');
            }
            
            $barang->delete();
            
            LogAktivitas::create([
                'id_pengguna' => Auth::id(),
                'aksi' => 'HAPUS',
                'tabel' => 'barang',
                'id_record' => $barang->id,
                'keterangan' => 'Menghapus aset: ' . $namaBarang
            ]);

            return redirect()->route('barang.index')
                             ->with('success', 'Data Aset berhasil dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Gagal menghapus aset', ['id_barang' => $barang->id, 'error' => $e->getMessage()]);
            return redirect()->route('barang.index')
                             ->with('error', 'Data Aset gagal dihapus. Silakan coba lagi atau hubungi administrator.');
        }
    }
    
    /**
     * Menampilkan form upload CSV (LOGIKA BARU DENGAN FILTER DINAS/BIDANG).
     */
    public function importCsvForm()
    {
        return view('barang.import', [
            'dinas' => Dinas::orderBy('nama_dinas', 'asc')->get(),
            'bidang' => Bidang::orderBy('nama_bidang', 'asc')->get(),
            'judul' => 'Import Aset dari CSV'
        ]);
    }
    /**
     * Memproses file CSV yang di-upload (LOGIKA BARU DENGAN DINAS/BIDANG).
     */
    public function importCsv(Request $request)
    {
        $validated = $request->validate(BatasDinas::aturanDinas() + [
            'csv_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:20480',
            'nama_sheet' => 'nullable|string|max:100',
            'uji_coba' => 'nullable|boolean',
        ]);

        // Simpan dengan ekstensi aslinya agar pembaca spreadsheet mengenali formatnya
        $file = $request->file('csv_file');
        $path = $file->storeAs('imports', Str::uuid() . '.' . strtolower($file->getClientOriginalExtension()));
        $ujiCoba = $request->boolean('uji_coba');

        ProcessAsetImport::dispatch(
            $path,
            Auth::user(),
            (int) $validated['id_dinas'],
            (int) $validated['id_bidang'],
            $validated['nama_sheet'] ?? null,
            $ujiCoba,
        );

        return redirect()->route('barang.index')
                        ->with('success', ($ujiCoba ? 'Uji coba impor' : 'Impor') . ' sedang diproses di background. '
                            . 'Hasil dan peringatan per baris dicatat di Log Aktivitas (menu admin, aksi '
                            . ($ujiCoba ? 'UJI IMPORT' : 'IMPORT') . ').');
    }
    /**
     * Mengekspor data aset ke file CSV (LOGIKA ASET BARU DENGAN FILTER).
     */
    public function exportCsv(Request $request) // Tambahkan Request $request
    {
        $fileName = 'data_aset_inventaris_' . date('Y-m-d') . '.csv';

        // Ambil query dasar, SAMA PERSIS DENGAN METHOD INDEX()
        $query = Barang::with(['dinas', 'bidang', 'jenis', 'sumber', 'kondisi', 'statusAset', 'lokasi', 'pengguna']);

        // Terapkan filter Dinas/Bidang (SAMA PERSIS DENGAN METHOD INDEX())
        if ($request->filled('id_dinas')) {
            $query->where('id_dinas', $request->id_dinas);
        }
        if ($request->filled('id_bidang')) {
            $query->where('id_bidang', $request->id_bidang);
        }
        if ($request->filled('id_lokasi')) {
            $query->where('id_lokasi', $request->id_lokasi);
        }
        if ($request->filled('kib')) {
            $query->where('kib', $request->kib);
        }
        
        $data_barang = $query->orderBy('id', 'asc')->get(); // Ambil semua data yang terfilter

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function() use ($data_barang) {
            $output = fopen('php://output', 'w');
            
            // Tulis Header Kolom (SESUAI TABEL LENGKAP KITA)
            fputcsv($output, [
                'ID',
                'Nama Barang / Jenis',
                'Dinas Pemilik',
                'Bidang Pemilik',
                'Kode Barang',
                'KIB',
                'Register',
                'Merk / Type',
                'No. Spek (Sertifikat/Pabrik/Dll)',
                'Bahan',
                'Tahun Pembelian',
                'Ukuran (P,S,D)',
                'Satuan',
                'Harga Satuan (Rp)',
                'Lokasi',
                'Kondisi',
                'Status Aset',
                'Pengguna',
                'Keterangan',
                'Tgl Input',
            ]);

            // Tulis Data Aset
            foreach ($data_barang as $barang) {
                fputcsv($output, [
                    $barang->id,
                    $barang->nama_barang,
                    $barang->dinas->nama_dinas ?? 'N/A',
                    $barang->bidang->nama_bidang ?? 'N/A',
                    $barang->kode_barang,
                    $barang->kib,
                    $barang->register,
                    $barang->merk_type,
                    $barang->nomor_spek,
                    $barang->bahan,
                    $barang->tahun_pembelian,
                    $barang->ukuran,
                    $barang->satuan,
                    $barang->harga,
                    $barang->lokasi->nama_lokasi ?? '',
                    $barang->kondisi->nama_kondisi ?? 'N/A',
                    $barang->statusAset->nama_status ?? 'N/A',
                    $barang->pengguna->nama ?? '',
                    $barang->keterangan,
                    $barang->created_at->format('Y-m-d'),
                ]);
            }
            fclose($output);
        };

        // Kembalikan response sebagai file download
        return new StreamedResponse($callback, 200, $headers);
    }
    /**
     * Mencari aset untuk AJAX search (LOGIKA ASET BARU).
     */
    public function cari(Request $request)
    {
        $keyword = $request->input('keyword');

        // Cari berdasarkan: nama, kode, register, atau merk
        $barang = Barang::with(['dinas', 'bidang', 'jenis', 'sumber', 'kondisi', 'statusAset', 'lokasi', 'pengguna'])
            ->where(function($query) use ($keyword) {
                $query->where('nama_barang', 'LIKE', "%$keyword%")
                      ->orWhere('kode_barang', 'LIKE', "%$keyword%")
                      ->orWhere('register', 'LIKE', "%$keyword%")
                      ->orWhere('merk_type', 'LIKE', "%$keyword%")
                      ->orWhereHas('lokasi', fn ($q) => $q->where('nama_lokasi', 'LIKE', "%$keyword%"))
                      ->orWhereHas('pengguna', fn ($q) => $q->where('nama', 'LIKE', "%$keyword%"));
            })
            ->orderBy('nama_barang', 'asc')
            ->limit(100) // hasil pencarian cepat dibatasi agar tidak memuat seluruh tabel
            ->get(); // Ambil sebagai Collection (bukan Paginator)

        // Kembalikan view partial (body tabel)
        // PASTIKAN NAMA FILE INI BENAR (sesuai yang kita buat di Tahap 2)
        return view('barang._tabel_aset', ['barang' => $barang]);
    }
}