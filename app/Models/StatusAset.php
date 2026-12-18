<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class StatusAset extends Model
{
    use HasFactory;
    protected $table = 'status_aset';
    public $timestamps = true;
    protected $fillable = ['nama_status'];

    /** Status yang dipakai logika peminjaman & dashboard (dicari berdasarkan nama). */
    public const STATUS_SISTEM = ['Tersedia', 'Dipinjam'];

    public function isStatusSistem(): bool
    {
        return in_array($this->nama_status, self::STATUS_SISTEM, true);
    }

    public function barang() {
        return $this->hasMany(Barang::class, 'id_status_aset');
    }
}