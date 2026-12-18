<?php

namespace App\Jobs;

use App\Imports\PembacaBukuInventaris;
use App\Models\Barang;
use App\Models\Scopes\BatasDinas;
use App\Models\JenisBarang;
use App\Models\KodeBarang;
use App\Models\Kondisi;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\StatusAset;
use App\Models\SumberBarang;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Impor aset dari file Buku Inventaris / BI U Sensus (XLS/XLSX/CSV) di background.
 * Hasil (jumlah dibuat, dilewati, peringatan per baris) dicatat di Log Aktivitas.
 */
class ProcessAsetImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Jenis sementara untuk aset hasil impor (file tidak punya kolom jenis). */
    public const JENIS_BELUM_DIKLASIFIKASI = 'Belum Diklasifikasi';

    /** Maksimal peringatan yang ditulis ke log aktivitas. */
    private const MAKS_PERINGATAN_DI_LOG = 25;

    public function __construct(
        protected string $filePath,
        protected User $user,
        protected int $id_dinas,
        protected int $id_bidang,
        protected ?string $namaSheet = null,
        protected bool $ujiCoba = false,
    ) {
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

    public function handle(): void
    {
        $pembaca = new PembacaBukuInventaris();
        $dibuat = 0;
        $dilewati = 0;
        $namaSheet = $this->namaSheet;

        DB::beginTransaction();
        try {
            [$namaSheet, $baris] = $this->bacaSheet($pembaca);
            $dataAset = $pembaca->baca($baris);
            $peringatan = $pembaca->peringatan;

            $jenisId = JenisBarang::firstOrCreate(['nama_jenis' => self::JENIS_BELUM_DIKLASIFIKASI])->id;
            $statusTersediaId = StatusAset::firstOrCreate(['nama_status' => 'Tersedia'])->id;

            foreach ($dataAset as $data) {
                [$jumlahDibuat, $jumlahDilewati] = $this->simpanBaris($data, $jenisId, $statusTersediaId, $peringatan);
                $dibuat += $jumlahDibuat;
                $dilewati += $jumlahDilewati;
            }

            $ringkasan = ($this->ujiCoba ? '[UJI COBA, tidak disimpan] ' : '')
                . "Impor sheet \"{$namaSheet}\": {$dibuat} unit aset "
                . ($this->ujiCoba ? 'akan dibuat' : 'dibuat')
                . ($dilewati > 0 ? ", {$dilewati} unit dilewati karena register sudah ada" : '')
                . (count($peringatan) > 0 ? ', ' . count($peringatan) . ' peringatan' : '') . '.';

            if ($peringatan !== []) {
                $ringkasan .= "\n- " . implode("\n- ", array_slice($peringatan, 0, self::MAKS_PERINGATAN_DI_LOG));
                if (count($peringatan) > self::MAKS_PERINGATAN_DI_LOG) {
                    $ringkasan .= "\n- ... dan " . (count($peringatan) - self::MAKS_PERINGATAN_DI_LOG) . ' peringatan lain (lihat log aplikasi).';
                }
                Log::info('Peringatan impor aset', ['file' => $this->filePath, 'peringatan' => $peringatan]);
            }

            // Mode uji coba: semua perubahan dibatalkan, hanya laporannya yang disimpan
            $this->ujiCoba ? DB::rollBack() : DB::commit();

            $this->catatLog($this->ujiCoba ? 'UJI IMPORT' : 'IMPORT', $ringkasan);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Import aset gagal', ['user_id' => $this->user->id, 'file' => $this->filePath, 'error' => $e->getMessage()]);

            $pesan = $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan saat memproses file. Detail ada di log aplikasi.';
            $this->catatLog('GAGAL IMPORT', 'Gagal impor' . ($namaSheet ? " sheet \"{$namaSheet}\"" : '') . ': ' . $pesan);
        } finally {
            Storage::delete($this->filePath);
        }
    }

    /**
     * Pilih sheet: sesuai nama bila diisi, selain itu sheet pertama yang header-nya dikenali.
     *
     * @return array{0: string, 1: array} [nama sheet, baris mentah]
     */
    private function bacaSheet(PembacaBukuInventaris $pembaca): array
    {
        $buku = IOFactory::load(Storage::path($this->filePath));

        if (filled($this->namaSheet)) {
            $sheet = collect($buku->getAllSheets())
                ->first(fn ($s) => mb_strtolower(trim($s->getTitle())) === mb_strtolower(trim($this->namaSheet)));
            if (! $sheet) {
                throw new RuntimeException('Sheet "' . $this->namaSheet . '" tidak ada. Sheet yang tersedia: '
                    . implode(', ', $buku->getSheetNames()) . '.');
            }

            return [$sheet->getTitle(), $sheet->toArray(null, true, false, false)];
        }

        foreach ($buku->getAllSheets() as $sheet) {
            $baris = $sheet->toArray(null, true, false, false);
            if ($pembaca->punyaHeader($baris)) {
                return [$sheet->getTitle(), $baris];
            }
        }

        throw new RuntimeException('Tidak ada sheet dengan header "Kode Barang" dan "Nama / Jenis Barang".');
    }

    /**
     * Simpan satu baris file (bisa beberapa unit).
     *
     * @return array{0: int, 1: int} [unit dibuat, unit dilewati]
     */
    private function simpanBaris(array $data, int $jenisId, int $statusTersediaId, array &$peringatan): array
    {
        $kode = $data['kode_barang'];
        if ($kode !== null && ! KodeBarang::formatValid($kode)) {
            $peringatan[] = "Baris {$data['baris']}: kode barang \"{$kode}\" tidak berformat Permendagri; disimpan tanpa kode.";
            $kode = null;
        }
        if ($kode !== null) {
            // Kode baru dari file didaftarkan ke master (belum terverifikasi)
            KodeBarang::daftarkanJikaBelumAda($kode, $data['nama_barang']);
        }

        $keterangan = $data['keterangan'];
        $status = $data['status'];

        // "Sudah Label" / "Belum Label" di kolom Status = penanda label, bukan status aset
        $sudahLabel = false;
        if ($status !== null && preg_match('/^(sudah|belum)\s*(di)?label$/i', $status, $m)) {
            $sudahLabel = strtolower($m[1]) === 'sudah';
            $status = null;
        }
        [$statusId, $kib] = $this->tentukanStatus($status, $statusTersediaId, $keterangan);

        $lokasi = Lokasi::cariAtauBuat($data['lokasi']);
        if ($lokasi && ! $lokasi->id_penanggung_jawab && ($pj = Pegawai::cariAtauBuat($data['penanggung_jawab']))) {
            $lokasi->update(['id_penanggung_jawab' => $pj->id]);
        }

        $atribut = [
            'id_dinas' => $this->id_dinas,
            'id_bidang' => $this->id_bidang,
            'id_jenis' => $jenisId,
            'id_sumber' => SumberBarang::firstOrCreate(['nama_sumber' => $data['asal']])->id,
            'id_kondisi' => Kondisi::cariAtauBuat($data['keadaan'])->id,
            'id_status_aset' => $statusId,
            'id_lokasi' => $lokasi?->id,
            'id_pengguna' => Pegawai::cariAtauBuat($data['pengguna'])?->id,
            'nama_barang' => $data['nama_barang'],
            'kode_barang' => $kode,
            'kib' => $kib, // ditimpa otomatis bila kode barang dikenali
            'merk_type' => $data['merk_type'],
            'nomor_spek' => $data['nomor_spek'],
            'bahan' => $data['bahan'],
            'ukuran' => $data['ukuran'],
            'satuan' => $data['satuan'],
            'keterangan' => $keterangan,
            'sudah_label' => $sudahLabel,
            'tahun_pembelian' => $data['tahun_pembelian'],
            'harga' => $data['harga_satuan'],
        ];

        // Register: angka/rentang dari file, atau lanjut dari register terakhir kode barang
        $registerAwal = $data['register_awal'];
        if ($registerAwal === null && $data['register_teks'] === null && $kode !== null) {
            $registerAwal = Barang::registerBerikutnya($kode);
        }

        $dibuat = 0;
        $dilewati = 0;
        for ($i = 0; $i < $data['jumlah']; $i++) {
            $register = $registerAwal !== null
                ? Barang::formatRegister((string) ($registerAwal + $i))
                : ($i === 0 ? $data['register_teks'] : null);

            // Impor ulang file yang sama tidak menggandakan aset
            if ($kode !== null && $register !== null
                && Barang::withoutGlobalScope(BatasDinas::class)->withTrashed()->where('kode_barang', $kode)->where('register', $register)->exists()) {
                $dilewati++;
                continue;
            }

            Barang::create(['register' => $register] + $atribut);
            $dibuat++;
        }

        return [$dibuat, $dilewati];
    }

    /**
     * Kolom Status di sheet sensus berisi campuran status aset ("Hilang"),
     * klasifikasi ("KIB C"), dan catatan sensus ("Sudah Label", "Reklasifikasi").
     * Hanya status aset yang sudah dikenal yang dipakai; catatan lain disimpan
     * di keterangan agar tidak hilang.
     *
     * @return array{0: int, 1: ?string} [id status aset, KIB]
     */
    private function tentukanStatus(?string $status, int $statusTersediaId, ?string &$keterangan): array
    {
        if ($status === null) {
            return [$statusTersediaId, null];
        }

        if (preg_match('/^KIB\s*([A-F])$/i', $status, $m)) {
            return [$statusTersediaId, strtoupper($m[1])];
        }

        $dikenal = StatusAset::whereRaw('LOWER(nama_status) = ?', [mb_strtolower($status)])->value('id');
        if ($dikenal) {
            return [$dikenal, null];
        }

        $keterangan = trim(($keterangan ?? '') . ' [Status sensus: ' . $status . ']');

        return [$statusTersediaId, null];
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => $this->user->id,
            'aksi' => $aksi,
            'tabel' => 'barang',
            'keterangan' => Str::limit($keterangan, 60000),
        ]);
    }
}
