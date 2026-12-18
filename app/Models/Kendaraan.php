<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Kendaraan extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('dinas', Scopes\BatasDinas::lewatBarang());
    }

    protected $table = 'kendaraan';

    /** STNK dianggap "segera jatuh tempo" bila berakhir dalam sekian hari. */
    public const HARI_PERINGATAN_STNK = 30;

    public const DAFTAR_RODA = [2 => 'Roda 2 (Dua)', 4 => 'Roda 4 (Empat)', 6 => 'Roda 6 atau lebih'];

    protected $fillable = [
        'id_barang', 'jenis_roda', 'no_polisi', 'no_polisi_lama', 'no_rangka', 'no_mesin',
        'no_bpkb', 'isi_silinder', 'warna', 'tahun_pembuatan', 'masa_berlaku_stnk', 'peruntukan',
    ];

    protected $casts = [
        'masa_berlaku_stnk' => 'date',
        'jenis_roda' => 'integer',
        'tahun_pembuatan' => 'integer',
    ];

    /** "d 1834  v" -> "D 1834 V"; kosong dan "-" jadi null. */
    public static function normalisasiNomor(?string $nilai): ?string
    {
        $nilai = trim(preg_replace('/\s+/u', ' ', (string) $nilai));

        return ($nilai === '' || $nilai === '-') ? null : mb_strtoupper($nilai);
    }

    /** Nomor rangka/mesin tanpa spasi dan tanda baca, untuk pencocokan. */
    public static function kunciNomor(?string $nilai): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $nilai));
    }

    public function setNoPolisiAttribute($v): void { $this->attributes['no_polisi'] = self::normalisasiNomor($v); }
    public function setNoPolisiLamaAttribute($v): void { $this->attributes['no_polisi_lama'] = self::normalisasiNomor($v); }
    public function setNoRangkaAttribute($v): void { $this->attributes['no_rangka'] = self::normalisasiNomor($v); }
    public function setNoMesinAttribute($v): void { $this->attributes['no_mesin'] = self::normalisasiNomor($v); }
    public function setNoBpkbAttribute($v): void { $this->attributes['no_bpkb'] = self::normalisasiNomor($v); }

    /**
     * Status STNK: 'lewat' (sudah habis), 'segera' (habis dalam 30 hari),
     * 'berlaku', atau null bila tanggal belum diisi.
     */
    public function getStatusStnkAttribute(): ?string
    {
        if (! $this->masa_berlaku_stnk) {
            return null;
        }
        $hariIni = Carbon::today();
        if ($this->masa_berlaku_stnk->lt($hariIni)) {
            return 'lewat';
        }

        return $this->masa_berlaku_stnk->lte($hariIni->copy()->addDays(self::HARI_PERINGATAN_STNK)) ? 'segera' : 'berlaku';
    }

    /** Kendaraan yang STNK-nya sudah lewat atau habis dalam 30 hari. */
    public function scopeStnkPerluDiperpanjang(Builder $query): Builder
    {
        return $query->whereNotNull('masa_berlaku_stnk')
            ->whereDate('masa_berlaku_stnk', '<=', Carbon::today()->addDays(self::HARI_PERINGATAN_STNK));
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang');
    }
}
