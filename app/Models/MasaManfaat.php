<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasaManfaat extends Model
{
    protected $table = 'masa_manfaat';

    protected $fillable = ['kode_awalan', 'uraian', 'tahun'];

    protected $casts = ['tahun' => 'integer'];

    public function setKodeAwalanAttribute($nilai): void
    {
        $this->attributes['kode_awalan'] = trim((string) $nilai, " .\t");
    }
}
