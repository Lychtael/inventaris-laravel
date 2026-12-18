<?php

namespace App\Jobs;

// (Tambahkan semua 'use' statement yang diperlukan di sini)
use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\SumberBarang;
use App\Models\Kondisi;
use App\Models\Lokasi;
use App\Models\KodeBarang;
use App\Models\Pegawai;
use App\Models\StatusAset;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel; // <-- Pakai Maatwebsite/Excel

class ProcessAsetImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Jenis sementara untuk aset hasil impor (file tidak punya kolom jenis). */
    public const JENIS_BELUM_DIKLASIFIKASI = 'Belum Diklasifikasi';

    protected $filePath;
    protected $user;
    protected $id_dinas;
    protected $id_bidang;

    /**
     * Create a new job instance. (Konstruktor kita sudah benar)
     */
    public function __construct(string $filePath, User $user, int $id_dinas, int $id_bidang)
    {
        $this->filePath = $filePath;
        $this->user = $user;
        $this->id_dinas = $id_dinas;
        $this->id_bidang = $id_bidang;
    }

    /**
     * Baca angka dari sel Excel/CSV.
     * Sel angka (int/float) dipakai apa adanya; teks dibersihkan dari "Rp"/spasi
     * dan dibaca dengan format Indonesia (titik = ribuan, koma = desimal).
     * Contoh: 349200.5 -> 349200.5, "Rp 44.697.600" -> 44697600, "349.200,00" -> 349200.
     */
    public static function parseAngka($nilai): float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }

        $teks = str_ireplace(['Rp', ' ', "\u{A0}"], '', trim((string) $nilai));
        if ($teks === '' || $teks === '-') {
            return 0.0;
        }

        // Teks angka biasa tanpa pemisah ribuan, mis. "349200.5" dari CSV
        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $teks)) {
            return (float) $teks;
        }

        $teks = str_replace(['.', ','], ['', '.'], $teks);

        return is_numeric($teks) ? (float) $teks : 0.0;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $fullPath = Storage::path($this->filePath);

        $barisCsvKe = 0;

        DB::beginTransaction();
        try {
            // === LOGIKA BARU: BACA DENGAN EXCEL LIBRARY ===
            $rows = Excel::toArray(new \StdClass, $fullPath)[0]; // Ambil sheet pertama [0]
            
            $jenis_id = null;
            $totalAsetDibuat = 0;
            $totalDilewati = 0; // unit yang (kode_barang, register)-nya sudah ada
            $barisCsvKe = 0; // Index array dimulai dari 0

            // Baca semua baris dari file Excel
            foreach ($rows as $index => $row) {
                $barisCsvKe = $index + 1;

                // Lewati 15 baris header sampah (index 0 s/d 14)
                if ($index < 15) {
                    continue; 
                }

                // Lewati baris kosong
                if (count($row) <= 1 && empty($row[0])) {
                    continue;
                }
                
                // === LOGIKA BACA DENGAN INDEX (SESUAI CSV) ===
                $kode_barang = trim($row[1] ?? null);
                $register = trim($row[2] ?? null);
                $nama_barang_dan_jenis = trim($row[3] ?? null); 
                $merk_type = trim($row[4] ?? null);
                $nomor_spek = trim($row[5] ?? null);
                $bahan = trim($row[6] ?? null);
                $asal_perolehan = trim($row[7] ?? null);
                $tahun_pembelian_str = trim($row[8] ?? null);
                if (is_numeric($tahun_pembelian_str) && $tahun_pembelian_str > 40000) {
                     $tahun_pembelian = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tahun_pembelian_str)->format('Y');
                } else {
                     $tahun_pembelian = !empty($tahun_pembelian_str) ? (int)$tahun_pembelian_str : null;
                }
                $ukuran = trim($row[9] ?? null); 
                $satuan = trim($row[10] ?? null);
                $keadaan_barang = trim($row[11] ?? null); // B/KB/RB
                $jumlah_str = trim($row[12] ?? 1); 
                $jumlah = !empty($jumlah_str) ? (int)$jumlah_str : 1; 
                $harga = self::parseAngka($row[13] ?? 0); // JUMLAH Harga (total seluruh unit)
                $keterangan = trim($row[14] ?? null);
                $lokasi_csv = trim($row[15] ?? null);
                $penanggung_jawab = trim($row[16] ?? null);
                $pengguna = trim($row[17] ?? null);
                $status_csv = trim($row[18] ?? 'Tersedia'); 
                // Sheet sensus menulis klasifikasi di kolom status ("KIB C"): jadikan KIB, bukan status
                $kib_csv = null;
                if (preg_match('/^KIB\s*([A-F])$/i', $status_csv, $m)) {
                    $kib_csv = strtoupper($m[1]);
                    $status_csv = '';
                }
                if ($status_csv === '') {
                    $status_csv = 'Tersedia';
                }
                // ======================================
                
                // Validasi data wajib
                if (empty($nama_barang_dan_jenis) || empty($asal_perolehan) || empty($keadaan_barang)) {
                    Log::warning("Import Excel: Lewati baris {$barisCsvKe}, data wajib (nama, asal, kondisi) kosong.");
                    continue; 
                }

                // Cari or create ID master (KECUALI LOKASI)
                // File Excel tidak punya kolom jenis; nama barang BUKAN jenis (dulu tiap nama
                // barang jadi jenis baru). Diklasifikasi ulang manual / lewat kode barang nanti.
                $jenis_id ??= JenisBarang::firstOrCreate(['nama_jenis' => self::JENIS_BELUM_DIKLASIFIKASI])->id;
                $sumber_id = SumberBarang::firstOrCreate(['nama_sumber' => $asal_perolehan])->id;
                $kondisi_id = Kondisi::cariAtauBuat($keadaan_barang)->id; // B/KB/RB atau nama lengkap
                // Hanya status aset yang dikenal (Tersedia, Dipinjam, Hilang, ...) yang dipakai.
                // Catatan sensus lain ("Sudah Label", "Reklasifikasi") tidak dijadikan status
                // baru, tetapi disimpan di keterangan agar tidak hilang.
                $status = StatusAset::whereRaw('LOWER(nama_status) = ?', [mb_strtolower($status_csv)])->first();
                if (! $status) {
                    $keterangan = trim($keterangan . ' [Status sensus: ' . $status_csv . ']');
                    $status = StatusAset::firstOrCreate(['nama_status' => 'Tersedia']);
                }
                $status_id = $status->id;
                $lokasi = Lokasi::cariAtauBuat($lokasi_csv);
                $lokasi_id = $lokasi?->id;
                $pengguna_id = Pegawai::cariAtauBuat($pengguna)?->id;

                // Penanggung jawab ruangan diisi bila lokasi belum punya
                if ($lokasi && ! $lokasi->id_penanggung_jawab && ($pj = Pegawai::cariAtauBuat($penanggung_jawab))) {
                    $lokasi->update(['id_penanggung_jawab' => $pj->id]);
                }

                // Register awal: angka/rentang dari file ("000124 s/d 000128"),
                // atau lanjut dari register terakhir kode barang bila kosong.
                $kode = Barang::formatKodeBarang($kode_barang);
                if (KodeBarang::formatValid($kode)) {
                    // Kode baru dari file didaftarkan ke master (belum terverifikasi)
                    KodeBarang::daftarkanJikaBelumAda($kode, $nama_barang_dan_jenis);
                }
                $rentang = Barang::parseRentangRegister($register);
                if ($rentang !== null) {
                    $registerAwal = $rentang[0];
                    if ($rentang[1] - $rentang[0] + 1 !== $jumlah) {
                        Log::warning("Import Excel: baris {$barisCsvKe}, rentang register {$register} tidak sama dengan jumlah {$jumlah}; dipakai jumlah.");
                    }
                } elseif ($kode !== null && Barang::formatRegister($register) === null) {
                    $registerAwal = Barang::registerBerikutnya($kode);
                } else {
                    $registerAwal = null; // register teks bebas / tanpa kode barang
                }

                // LOGIKA UTAMA: Loop berdasarkan 'JUMLAH' (1 record = 1 unit)
                for ($i = 0; $i < $jumlah; $i++) {
                    $registerUnit = $registerAwal !== null
                        ? Barang::formatRegister((string) ($registerAwal + $i))
                        : ($i === 0 ? Barang::formatRegister($register) : null);

                    // Impor ulang file yang sama tidak menggandakan aset
                    if ($kode !== null && $registerUnit !== null
                        && Barang::withTrashed()->where('kode_barang', $kode)->where('register', $registerUnit)->exists()) {
                        $totalDilewati++;
                        continue;
                    }

                    Barang::create([
                        // Data dari Dropdown
                        'id_dinas' => $this->id_dinas,
                        'id_bidang' => $this->id_bidang,
                        
                        // Data dari Tabel Master
                        'id_jenis' => $jenis_id,
                        'id_sumber' => $sumber_id,
                        'id_kondisi' => $kondisi_id,
                        'id_status_aset' => $status_id,

                        // Data Teks Manual dari CSV
                        'nama_barang' => $nama_barang_dan_jenis,
                        'kode_barang' => $kode_barang,
                        'kib' => $kib_csv, // ditimpa otomatis bila kode barang dikenali
                        'register' => $registerUnit,
                        'merk_type' => $merk_type,
                        'nomor_spek' => $nomor_spek,
                        'bahan' => $bahan,
                        'ukuran' => $ukuran,
                        'satuan' => $satuan,
                        'id_lokasi' => $lokasi_id,
                        'id_pengguna' => $pengguna_id,
                        'keterangan' => $keterangan,
                        
                        // Data Angka Manual dari CSV
                        'tahun_pembelian' => $tahun_pembelian,
                        'harga' => ($jumlah > 0) ? ($harga / $jumlah) : 0, 
                    ]);
                    $totalAsetDibuat++;
                }
            } // end foreach

            LogAktivitas::create([
                'id_pengguna' => $this->user->id,
                'aksi' => 'IMPORT',
                'tabel' => 'barang',
                'keterangan' => "Berhasil mengimpor {$totalAsetDibuat} unit aset dari file Excel/CSV."
                    . ($totalDilewati > 0 ? " {$totalDilewati} unit dilewati karena register sudah ada." : '')
            ]);
            
            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import Excel Gagal Total: ' . $e->getMessage(), ['user_id' => $this->user->id, 'file' => $this->filePath, 'line' => $e->getLine()]);
            LogAktivitas::create([
                'id_pengguna' => $this->user->id,
                'aksi' => 'GAGAL IMPORT',
                'tabel' => 'barang',
                'keterangan' => 'Gagal total impor Excel/CSV di baris file ke-' . $barisCsvKe . ': ' . $e->getMessage()
            ]);
        } finally {
            // Hapus file
            Storage::delete($this->filePath); 
        }
    }
}