<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LampiranBarang extends Model
{
    protected $table = 'lampiran_barang';

    /** Disk privat (storage/app/private); berkas tidak bisa diakses langsung dari web. */
    public const DISK = 'local';
    public const FOLDER = 'lampiran';
    public const MAKS_KB = 10240;
    public const EKSTENSI = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public const DAFTAR_JENIS = [
        'foto' => 'Foto Aset',
        'sertifikat' => 'Sertifikat Tanah',
        'bpkb' => 'BPKB',
        'stnk' => 'STNK',
        'sk' => 'SK (penetapan / penghapusan)',
        'bast' => 'BAST / Berita Acara',
        'faktur' => 'Faktur / Kuitansi / Kontrak',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = ['id_barang', 'jenis', 'nama_asli', 'path', 'mime', 'ukuran', 'keterangan', 'id_user'];

    protected static function booted(): void
    {
        // Ikut terbatas per dinas lewat asetnya
        static::addGlobalScope('dinas', Scopes\BatasDinas::lewatBarang());

        // Hapus berkas fisik saat record lampiran dihapus
        static::deleted(fn (self $lampiran) => Storage::disk(self::DISK)->delete($lampiran->path));
    }

    public function getNamaJenisAttribute(): string
    {
        return self::DAFTAR_JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getGambarAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function getUkuranTerbacaAttribute(): string
    {
        return $this->ukuran >= 1048576
            ? number_format($this->ukuran / 1048576, 1, ',', '.') . ' MB'
            : number_format(max(1, $this->ukuran / 1024), 0, ',', '.') . ' KB';
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
