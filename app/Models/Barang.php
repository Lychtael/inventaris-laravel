<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $table = 'barang';
    
    // Kita pakai timestamps() standar, bukan 'dibuat_pada' lagi
    public $timestamps = true; 

    /**
     * Kolom yang boleh diisi (sesuai migrasi LENGKAP)
     * Sesuai analisismu: (Grup 1 Dropdown, Grup 2 Manual)
     */
    protected $fillable = [
        // GRUP 1: Relasi (Dropdown)
        'id_dinas',
        'id_bidang',
        'id_jenis', 
        'id_sumber', 
        'id_kondisi',
        'id_status_aset',
        'id_lokasi',
        
        // GRUP 2: Data Unik (Input Manual Teks)
        'nama_barang', 
        'kode_barang', 
        'kib',
        'register', 
        'merk_type',
        'nomor_spek',
        'bahan',
        'ukuran',
        'satuan',
        'id_pengguna',
        'keterangan',

        // GRUP 3: Data Unik (Input Manual Angka)
        'tahun_pembelian',
        'harga',

        // GRUP 4: Label
        'sudah_label',
        'tanggal_label',
    ];

    protected $casts = [
        'sudah_label' => 'boolean',
        'tanggal_label' => 'date',
    ];

    /** Kartu Inventaris Barang sesuai Permendagri. */
    public const DAFTAR_KIB = [
        'A' => 'KIB A - Tanah',
        'B' => 'KIB B - Peralatan dan Mesin',
        'C' => 'KIB C - Gedung dan Bangunan',
        'D' => 'KIB D - Jalan, Irigasi dan Jaringan',
        'E' => 'KIB E - Aset Tetap Lainnya',
        'F' => 'KIB F - Konstruksi Dalam Pengerjaan',
    ];

    protected static function booted(): void
    {
        // User dinas hanya melihat aset dinasnya sendiri
        static::addGlobalScope(new Scopes\BatasDinas('barang.id_dinas'));

        // KIB mengikuti golongan kode barang bila bisa dibaca;
        // input manual hanya dipakai kalau kode barang tidak dikenali.
        static::saving(function (Barang $barang) {
            $kib = self::kibDariKode($barang->kode_barang);
            if ($kib !== null) {
                $barang->kib = $kib;
            }
        });

        // Catat riwayat pengguna/lokasi setiap kali aset dibuat atau berpindah tangan
        static::created(function (Barang $barang) {
            if ($barang->id_pengguna || $barang->id_lokasi) {
                $barang->mulaiRiwayatPengguna();
            }
        });

        static::updated(function (Barang $barang) {
            // Audit trail: setiap perubahan aset dicatat beserta nilai lama/barunya
            LogAktivitas::catatPerubahan($barang, 'Mengubah data aset: ' . $barang->nama_barang
                . ' (' . ($barang->kode_barang ?? '-') . ' / ' . ($barang->register ?? '-') . ')');

            if ($barang->wasChanged(['id_pengguna', 'id_lokasi'])) {
                $barang->riwayatPengguna()->whereNull('tanggal_selesai')
                    ->update(['tanggal_selesai' => now()->toDateString()]);

                if ($barang->id_pengguna || $barang->id_lokasi) {
                    $barang->mulaiRiwayatPengguna();
                }
            }
        });
    }

    /**
     * Tentukan KIB dari golongan kode barang:
     * - Permendagri 108/2016: 1.3.G.xx... (1 = Aset, 3 = Aset Tetap, G = golongan 1-6)
     * - Permendagri 17/2007 : 0G.xx.xx... (golongan 01-06 di segmen pertama)
     */
    public static function kibDariKode(?string $kode): ?string
    {
        $segmen = array_map('trim', explode('.', trim((string) $kode)));
        $huruf = ['1' => 'A', '2' => 'B', '3' => 'C', '4' => 'D', '5' => 'E', '6' => 'F'];

        if (count($segmen) >= 3 && $segmen[0] === '1' && $segmen[1] === '3') {
            return $huruf[ltrim($segmen[2], '0')] ?? null;
        }

        if (count($segmen) >= 2 && strlen($segmen[0]) === 2 && ctype_digit($segmen[0])) {
            return $huruf[ltrim($segmen[0], '0')] ?? null;
        }

        return null;
    }

    public function getNamaKibAttribute(): ?string
    {
        return self::DAFTAR_KIB[$this->kib] ?? null;
    }

    /** Register Permendagri: 6 digit dengan nol di depan, urut per kode barang. */
    public const PANJANG_REGISTER = 6;

    /** Awalan kode barang Alat Angkutan (Permendagri 108/2016). */
    public const KODE_ALAT_ANGKUTAN = '1.3.2.02';

    /**
     * Rapikan register: angka murni dipad jadi 6 digit ("124" -> "000124"),
     * nilai kosong atau "-" jadi null, selain itu dibiarkan apa adanya.
     */
    public static function formatRegister($register): ?string
    {
        $register = trim((string) $register);

        if ($register === '' || $register === '-') {
            return null;
        }

        return ctype_digit($register)
            ? str_pad(ltrim($register, '0') ?: '0', self::PANJANG_REGISTER, '0', STR_PAD_LEFT)
            : $register;
    }

    /**
     * Baca register tunggal ("000124") atau rentang ("000124 s/d 000128",
     * "124-128", "124 sampai 128"). Hasil [awal, akhir] dalam angka,
     * atau null bila bukan register angka.
     */
    public static function parseRentangRegister($register): ?array
    {
        $register = trim((string) $register);

        if (ctype_digit($register)) {
            return [(int) $register, (int) $register];
        }

        if (preg_match('/^(\d+)\s*(?:s\s*\/\s*d|s\.d\.?|sd|sampai|-)\s*(\d+)$/i', $register, $m)
            && (int) $m[2] >= (int) $m[1]) {
            return [(int) $m[1], (int) $m[2]];
        }

        return null;
    }

    /**
     * Nomor register berikutnya untuk satu kode barang (register angka terbesar + 1).
     */
    public static function registerBerikutnya(string $kodeBarang): int
    {
        $terakhir = static::withoutGlobalScope(Scopes\BatasDinas::class)->withTrashed()->where('kode_barang', $kodeBarang)
            ->whereNotNull('register')
            ->pluck('register')
            ->filter(fn ($r) => ctype_digit((string) $r))
            ->map(fn ($r) => (int) $r)
            ->max();

        return ($terakhir ?? 0) + 1;
    }

    protected function setRegisterAttribute($value): void
    {
        $this->attributes['register'] = self::formatRegister($value);
    }

    /** Kode barang kosong atau "-" disimpan sebagai null. */
    public static function formatKodeBarang($kode): ?string
    {
        $kode = KodeBarang::normalisasi($kode);

        return ($kode === null || $kode === '-') ? null : $kode;
    }

    protected function setKodeBarangAttribute($value): void
    {
        $this->attributes['kode_barang'] = self::formatKodeBarang($value);
    }

    /**
     * Alamat yang disimpan di QR label. Memakai kode barang + register (stabil
     * walau database dipindah); aset tanpa keduanya memakai id.
     */
    public function urlLabel(): string
    {
        return $this->kode_barang && $this->register
            ? route('aset.qr', ['kode' => $this->kode_barang, 'register' => $this->register])
            : route('barang.show', $this);
    }

    // === RELASI BARU (BELONGS TO) ===

    public function dinas() {
        return $this->belongsTo(Dinas::class, 'id_dinas');
    }

    public function bidang() {
        return $this->belongsTo(Bidang::class, 'id_bidang');
    }

    public function jenis() {
        return $this->belongsTo(JenisBarang::class, 'id_jenis');
    }

    public function sumber() {
        return $this->belongsTo(SumberBarang::class, 'id_sumber');
    }
    
    public function kondisi() {
        return $this->belongsTo(Kondisi::class, 'id_kondisi');
    }

    public function statusAset() {
        return $this->belongsTo(StatusAset::class, 'id_status_aset');
    }

    /** Uraian resmi kode barang dari master Permendagri. */
    public function referensiKode() {
        return $this->belongsTo(KodeBarang::class, 'kode_barang', 'kode');
    }

    public function lokasi() {
        return $this->belongsTo(Lokasi::class, 'id_lokasi');
    }

    public function pengguna() {
        return $this->belongsTo(Pegawai::class, 'id_pengguna');
    }

    /** Data kendaraan (nomor polisi, rangka, STNK, ...) untuk aset alat angkutan. */
    public function kendaraan() {
        return $this->hasOne(Kendaraan::class, 'id_barang');
    }

    // === RELASI HAS MANY ===

    public function lampiran() {
        return $this->hasMany(LampiranBarang::class, 'id_barang')->latest();
    }

    public function mutasi() {
        return $this->hasMany(MutasiBarang::class, 'id_barang');
    }

    public function peminjaman() {
        return $this->hasMany(Peminjaman::class, 'id_barang');
    }

    public function riwayatPengguna() {
        return $this->hasMany(RiwayatPengguna::class, 'id_barang'); // urutkan saat ditampilkan (update massal tidak boleh ber-ORDER BY di SQLite)
    }

    private function mulaiRiwayatPengguna(): void
    {
        $this->riwayatPengguna()->create([
            'id_pegawai' => $this->id_pengguna,
            'id_lokasi' => $this->id_lokasi,
            'tanggal_mulai' => now()->toDateString(),
            'id_user' => auth()->id(),
        ]);
    }
}