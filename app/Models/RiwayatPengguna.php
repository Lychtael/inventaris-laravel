<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat siapa memakai aset dan di mana, agar "pengguna terakhir" bisa ditelusuri.
 * Satu baris = satu periode; periode berjalan punya tanggal_selesai null.
 */
class RiwayatPengguna extends Model
{
    protected $table = 'riwayat_pengguna';

    protected $fillable = ['id_barang', 'id_pegawai', 'id_lokasi', 'tanggal_mulai', 'tanggal_selesai', 'id_user'];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai');
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi');
    }

    /** User yang mencatat perubahan. */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
