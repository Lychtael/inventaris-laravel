<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kondisi extends Model
{
    use HasFactory;

    protected $table = 'kondisi';
    public $timestamps = true;
    protected $fillable = ['kode', 'nama_kondisi'];

    /** Keadaan barang sesuai format Buku Inventaris Permendagri. */
    public const KODE_STANDAR = [
        'B' => 'Baik',
        'KB' => 'Kurang Baik',
        'RB' => 'Rusak Berat',
    ];

    /**
     * Kenali kode standar dari teks bebas: "B", "kb", "Baik", "Kurang Baik (KB)",
     * "Rusak Berat", dst. Null bila bukan kondisi standar.
     */
    public static function kodeDariTeks(?string $teks): ?string
    {
        $teks = strtoupper(trim((string) $teks));

        // Format "Nama (KODE)"
        if (preg_match('/\(([A-Z]{1,2})\)$/', $teks, $m) && isset(self::KODE_STANDAR[$m[1]])) {
            return $m[1];
        }

        if (isset(self::KODE_STANDAR[$teks])) {
            return $teks;
        }

        foreach (self::KODE_STANDAR as $kode => $nama) {
            if ($teks === strtoupper($nama)) {
                return $kode;
            }
        }

        return null;
    }

    /**
     * Cari kondisi dari teks file impor (kode atau nama), buat baru bila belum ada.
     */
    public static function cariAtauBuat(string $teks): self
    {
        $kode = self::kodeDariTeks($teks);

        if ($kode !== null) {
            return self::firstOrCreate(['kode' => $kode], ['nama_kondisi' => self::KODE_STANDAR[$kode]]);
        }

        return self::whereRaw('LOWER(nama_kondisi) = ?', [mb_strtolower(trim($teks))])->first()
            ?? self::create(['nama_kondisi' => trim($teks)]);
    }

    /** Label untuk dropdown/tabel, mis. "Baik (B)". */
    public function getLabelAttribute(): string
    {
        return $this->kode ? "{$this->nama_kondisi} ({$this->kode})" : $this->nama_kondisi;
    }

    public function barang()
    {
        return $this->hasMany(Barang::class, 'id_kondisi');
    }
}
