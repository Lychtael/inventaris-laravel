<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dinas extends Model
{
    use HasFactory;
    
    protected $table = 'dinas';
    public $timestamps = true; // Sesuai migrasi baru
    protected $fillable = ['nama_dinas', 'kode_lokasi'];

    /** "12. 01.10 " -> "12.01.10" */
    public function setKodeLokasiAttribute($nilai): void
    {
        $nilai = preg_replace('/\s+/', '', (string) $nilai);
        $this->attributes['kode_lokasi'] = $nilai === '' ? null : trim($nilai, '.');
    }

    /**
     * Relasi: Satu Dinas memiliki banyak Bidang
     */
    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_dinas');
    }

    /**
     * Relasi: Satu Dinas memiliki banyak Barang
     */
    public function barang()
    {
        return $this->hasMany(Barang::class, 'id_dinas');
    }
}