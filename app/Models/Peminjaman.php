<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Peminjaman extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('dinas', Scopes\BatasDinas::lewatBarang());
    }

    use HasFactory;
    protected $table = 'peminjaman';
    public $timestamps = true; // Sesuai migrasi baru
    protected $fillable = [
        'id_barang',
        'id_user_peminjam',
        'peminjam_eksternal',
        'tanggal_pinjam',
        'tanggal_kembali',
        'keterangan',
        'status_pinjam'
    ];

    // Tetap tampilkan aset yang sudah dihapus (soft delete) di riwayat peminjaman
    public function barang() {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }
    public function userPeminjam() {
        return $this->belongsTo(User::class, 'id_user_peminjam');
    }
}