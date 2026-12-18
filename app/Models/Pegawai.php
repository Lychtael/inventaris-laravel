<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pegawai: pengguna aset dan penanggung jawab ruangan.
 * Terpisah dari akun login (users); boleh ditautkan lewat id_user.
 */
class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $fillable = ['nip', 'nama', 'jabatan', 'id_bidang', 'id_user', 'aktif'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    /**
     * Rapikan nama dari teks bebas: spasi dirapikan, "-" atau kosong = null.
     * Gelar dibiarkan apa adanya.
     */
    public static function normalisasiNama(?string $nama): ?string
    {
        $nama = trim(preg_replace('/\s+/u', ' ', (string) $nama));

        return ($nama === '' || $nama === '-') ? null : $nama;
    }

    /** NIP disimpan tanpa spasi: "19720813 199703 2 003" -> "197208131997032003". */
    public static function normalisasiNip(?string $nip): ?string
    {
        $nip = preg_replace('/\D/', '', (string) $nip);

        return $nip === '' ? null : $nip;
    }

    /**
     * Cari pegawai berdasarkan nama (tidak peka huruf besar/kecil), buat bila belum ada.
     */
    public static function cariAtauBuat(?string $nama): ?self
    {
        $nama = self::normalisasiNama($nama);
        if ($nama === null) {
            return null;
        }

        return self::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first()
            ?? self::create(['nama' => $nama]);
    }

    protected function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = self::normalisasiNama($value);
    }

    protected function setNipAttribute($value): void
    {
        $this->attributes['nip'] = self::normalisasiNip($value);
    }

    public function getLabelAttribute(): string
    {
        return $this->jabatan ? "{$this->nama} ({$this->jabatan})" : $this->nama;
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'id_bidang');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /** Aset yang sedang dipakai pegawai ini. */
    public function barang()
    {
        return $this->hasMany(Barang::class, 'id_pengguna');
    }

    /** Ruangan yang menjadi tanggung jawab pegawai ini. */
    public function lokasi()
    {
        return $this->hasMany(Lokasi::class, 'id_penanggung_jawab');
    }

    public function riwayatPengguna()
    {
        return $this->hasMany(RiwayatPengguna::class, 'id_pegawai');
    }
}
