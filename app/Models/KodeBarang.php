<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Master kode barang Permendagri 108/2016, berjenjang 7 segmen:
 * Akun . Kelompok . Jenis . Objek . Rincian Objek . Sub Rincian . Sub-sub Rincian
 * contoh 1.3.2.05.002.006.002
 */
class KodeBarang extends Model
{
    use HasFactory;

    protected $table = 'kode_barang';

    protected $fillable = ['kode', 'uraian', 'terverifikasi'];

    protected $casts = [
        'level' => 'integer',
        'terverifikasi' => 'boolean',
    ];

    public const NAMA_LEVEL = [
        1 => 'Akun',
        2 => 'Kelompok',
        3 => 'Jenis',
        4 => 'Objek',
        5 => 'Rincian Objek',
        6 => 'Sub Rincian Objek',
        7 => 'Sub-sub Rincian Objek',
    ];

    /** Format kode: angka dipisah titik, mis. 1.3.2.05.002.006.002 */
    public const POLA_KODE = '/^\d+(\.\d+){0,6}$/';

    /**
     * Jenjang atas yang pasti (Akun, Kelompok, Jenis/golongan KIB).
     * Rincian di bawahnya diisi dari impor daftar resmi atau dari data aset.
     */
    public const REFERENSI_DASAR = [
        '1' => 'Aset',
        '1.3' => 'Aset Tetap',
        '1.3.1' => 'Tanah',
        '1.3.2' => 'Peralatan dan Mesin',
        '1.3.3' => 'Gedung dan Bangunan',
        '1.3.4' => 'Jalan, Irigasi dan Jaringan',
        '1.3.5' => 'Aset Tetap Lainnya',
        '1.3.6' => 'Konstruksi Dalam Pengerjaan',
    ];

    protected static function booted(): void
    {
        // Level, induk, dan KIB selalu diturunkan dari kode
        static::saving(function (KodeBarang $kode) {
            $kode->kode = self::normalisasi($kode->kode);
            $kode->level = count(explode('.', $kode->kode));
            $kode->kode_induk = self::indukDari($kode->kode);
            $kode->kib = Barang::kibDariKode($kode->kode);
        });
    }

    /** Buang spasi dan apostrof dari kode yang disalin dari Excel. */
    public static function normalisasi(?string $kode): ?string
    {
        $kode = preg_replace('/\s+/', '', trim((string) $kode, " \t\n\r\0\x0B'"));

        return $kode === '' ? null : $kode;
    }

    public static function formatValid(?string $kode): bool
    {
        return $kode !== null && preg_match(self::POLA_KODE, $kode) === 1;
    }

    public static function indukDari(string $kode): ?string
    {
        $posisi = strrpos($kode, '.');

        return $posisi === false ? null : substr($kode, 0, $posisi);
    }

    /**
     * Daftarkan kode yang belum ada di master (mis. dari file impor aset),
     * ditandai belum terverifikasi agar dicek admin terhadap daftar resmi.
     */
    public static function daftarkanJikaBelumAda(string $kode, string $uraian): self
    {
        return self::firstOrCreate(
            ['kode' => self::normalisasi($kode)],
            ['uraian' => $uraian, 'terverifikasi' => false]
        );
    }

    public function getNamaLevelAttribute(): ?string
    {
        return self::NAMA_LEVEL[$this->level] ?? null;
    }

    public function induk()
    {
        return $this->belongsTo(self::class, 'kode_induk', 'kode');
    }

    public function barang()
    {
        return $this->hasMany(Barang::class, 'kode_barang', 'kode');
    }
}
