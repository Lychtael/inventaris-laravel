<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    use HasFactory;

    protected $table = 'lokasi';
    public $timestamps = true;

    protected $fillable = [
        'kode_lokasi',
        'nama_lokasi',
        'id_bidang',
        'gedung',
        'lantai',
        'id_penanggung_jawab',
    ];

    /**
     * Rapikan penulisan nama lokasi agar variasi ketik tidak jadi lokasi baru:
     * spasi ganda dirapikan dan tanda "-" selalu diapit satu spasi.
     * Contoh: " BMD-KORPRI " dan "BMD  -  KORPRI" -> "BMD - KORPRI".
     */
    public static function normalisasiNama(?string $nama): ?string
    {
        if ($nama === null) {
            return null;
        }

        $nama = preg_replace('/\s*-\s*/u', ' - ', $nama);
        $nama = trim(preg_replace('/\s+/u', ' ', $nama));

        return ($nama === '' || $nama === '-') ? null : $nama;
    }

    /**
     * Cari lokasi berdasarkan nama (sudah dinormalisasi), buat baru bila belum ada.
     */
    public static function cariAtauBuat(?string $nama): ?self
    {
        $nama = self::normalisasiNama($nama);

        return $nama === null ? null : self::firstOrCreate(['nama_lokasi' => $nama]);
    }

    protected function setNamaLokasiAttribute($value): void
    {
        $this->attributes['nama_lokasi'] = self::normalisasiNama($value);
    }

    public function penanggungJawab()
    {
        return $this->belongsTo(Pegawai::class, 'id_penanggung_jawab');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'id_bidang');
    }

    public function barang()
    {
        return $this->hasMany(Barang::class, 'id_lokasi');
    }
}
