<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensusDetail extends Model
{
    protected $table = 'sensus_detail';

    public const DITEMUKAN = 'ditemukan';
    public const TIDAK_DITEMUKAN = 'tidak_ditemukan';

    protected $fillable = [
        'id_sensus', 'id_barang', 'hasil', 'id_kondisi_buku', 'id_lokasi_buku', 'id_kondisi', 'id_lokasi',
        'label_terpasang', 'catatan', 'id_user', 'dicek_pada',
    ];

    protected $casts = [
        'label_terpasang' => 'boolean',
        'dicek_pada' => 'datetime',
    ];

    public function sensus()
    {
        return $this->belongsTo(Sensus::class, 'id_sensus');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function kondisiBuku()
    {
        return $this->belongsTo(Kondisi::class, 'id_kondisi_buku');
    }

    public function lokasiBuku()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi_buku');
    }

    public function kondisiBerubah(): bool
    {
        return $this->hasil === self::DITEMUKAN && $this->id_kondisi && $this->id_kondisi != $this->id_kondisi_buku;
    }

    public function lokasiBerubah(): bool
    {
        return $this->hasil === self::DITEMUKAN && $this->id_lokasi && $this->id_lokasi != $this->id_lokasi_buku;
    }

    public function kondisi()
    {
        return $this->belongsTo(Kondisi::class, 'id_kondisi');
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
