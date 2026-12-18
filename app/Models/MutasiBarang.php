<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiBarang extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('dinas', Scopes\BatasDinas::lewatBarang());
    }

    protected $table = 'mutasi_barang';

    public const PENAMBAHAN = 'penambahan';
    public const PENGHAPUSAN = 'penghapusan';
    public const REKLASIFIKASI = 'reklasifikasi';
    public const KOREKSI_NILAI = 'koreksi_nilai';

    public const DAFTAR_JENIS = [
        self::PENAMBAHAN => 'Penambahan',
        self::PENGHAPUSAN => 'Penghapusan',
        self::REKLASIFIKASI => 'Reklasifikasi',
        self::KOREKSI_NILAI => 'Koreksi Nilai',
    ];

    /** Alasan penghapusan BMD yang umum (Permendagri 19/2016); boleh diisi lain. */
    public const ALASAN_PENGHAPUSAN = [
        'Rusak berat / tidak dapat digunakan',
        'Hilang',
        'Dijual / dilelang',
        'Dihibahkan',
        'Dipindahtangankan ke SKPD lain',
        'Dimusnahkan',
        'Sebab lain',
    ];

    protected $fillable = [
        'id_barang', 'jenis', 'tanggal', 'nomor_dokumen', 'alasan',
        'nilai_lama', 'nilai_baru', 'data_lama', 'data_baru', 'keterangan', 'id_user',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai_lama' => 'decimal:2',
        'nilai_baru' => 'decimal:2',
        'data_lama' => 'array',
        'data_baru' => 'array',
    ];

    /**
     * Catat satu mutasi. Dipanggil dari controller (bukan event model) agar
     * aset hasil impor data lama tidak tercatat sebagai penambahan baru.
     */
    public static function catat(Barang $barang, string $jenis, array $atribut = []): self
    {
        return self::create($atribut + [
            'id_barang' => $barang->id,
            'jenis' => $jenis,
            'tanggal' => now()->toDateString(),
            'id_user' => auth()->id(),
        ]);
    }

    public function getNamaJenisAttribute(): string
    {
        return self::DAFTAR_JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Ringkasan perubahan untuk tabel dan laporan. */
    public function getUraianAttribute(): string
    {
        $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

        return match ($this->jenis) {
            self::PENAMBAHAN => 'Perolehan ' . $rupiah($this->nilai_baru),
            self::PENGHAPUSAN => trim(($this->alasan ?? 'Dihapuskan') . ', nilai ' . $rupiah($this->nilai_lama)),
            self::REKLASIFIKASI => ($this->data_lama['kode_barang'] ?? '-') . ' / ' . ($this->data_lama['register'] ?? '-')
                . ' menjadi ' . ($this->data_baru['kode_barang'] ?? '-') . ' / ' . ($this->data_baru['register'] ?? '-'),
            self::KOREKSI_NILAI => $rupiah($this->nilai_lama) . ' menjadi ' . $rupiah($this->nilai_baru),
            default => '',
        };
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
