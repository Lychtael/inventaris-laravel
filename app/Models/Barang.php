<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use HasFactory;
    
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
        'register', 
        'merk_type',
        'nomor_spek',
        'bahan',
        'ukuran',
        'satuan',
        'pengguna',
        'keterangan',

        // GRUP 3: Data Unik (Input Manual Angka)
        'tahun_pembelian',
        'harga',
    ];

    /** Register Permendagri: 6 digit dengan nol di depan, urut per kode barang. */
    public const PANJANG_REGISTER = 6;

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
        $terakhir = static::where('kode_barang', $kodeBarang)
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
        $kode = trim((string) $kode);

        return ($kode === '' || $kode === '-') ? null : $kode;
    }

    protected function setKodeBarangAttribute($value): void
    {
        $this->attributes['kode_barang'] = self::formatKodeBarang($value);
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

    public function lokasi() {
        return $this->belongsTo(Lokasi::class, 'id_lokasi');
    }

    // === RELASI HAS MANY ===

    public function peminjaman() {
        return $this->hasMany(Peminjaman::class, 'id_barang');
    }
}