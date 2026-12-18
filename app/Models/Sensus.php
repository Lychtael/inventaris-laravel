<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Sensus extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new Scopes\BatasDinas('sensus.id_dinas'));
    }

    protected $table = 'sensus';

    public const BERJALAN = 'berjalan';
    public const SELESAI = 'selesai';

    protected $fillable = [
        'nama', 'tanggal_mulai', 'tanggal_selesai', 'status',
        'id_dinas', 'id_bidang', 'id_lokasi', 'catatan', 'id_user', 'diterapkan_pada',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'diterapkan_pada' => 'datetime',
    ];

    public function isBerjalan(): bool
    {
        return $this->status === self::BERJALAN;
    }

    /** Aset yang menjadi sasaran sensus ini (sesuai cakupan). */
    public function queryTarget(): Builder
    {
        return Barang::query()
            ->when($this->id_dinas, fn ($q) => $q->where('barang.id_dinas', $this->id_dinas))
            ->when($this->id_bidang, fn ($q) => $q->where('barang.id_bidang', $this->id_bidang))
            ->when($this->id_lokasi, fn ($q) => $q->where('barang.id_lokasi', $this->id_lokasi));
    }

    public function mencakup(Barang $barang): bool
    {
        return (! $this->id_dinas || $barang->id_dinas == $this->id_dinas)
            && (! $this->id_bidang || $barang->id_bidang == $this->id_bidang)
            && (! $this->id_lokasi || $barang->id_lokasi == $this->id_lokasi);
    }

    /** Uraian cakupan untuk judul dan berita acara. */
    public function getCakupanAttribute(): string
    {
        $bagian = array_filter([
            $this->dinas?->nama_dinas,
            $this->bidang?->nama_bidang,
            $this->lokasi ? 'Ruangan ' . $this->lokasi->nama_lokasi : null,
        ]);

        return $bagian ? implode(' / ', $bagian) : 'Semua aset';
    }

    /**
     * Ringkasan progres: target, sudah dicek, ditemukan, tidak ditemukan,
     * kondisi berubah, dan pindah lokasi (dibanding data aset saat ini).
     */
    public function ringkasan(): array
    {
        // Selisih dihitung terhadap data buku yang dicatat saat aset dicek
        $detail = $this->detail()
            ->selectRaw("COUNT(*) as dicek,
                SUM(CASE WHEN hasil = 'ditemukan' THEN 1 ELSE 0 END) as ditemukan,
                SUM(CASE WHEN hasil = 'tidak_ditemukan' THEN 1 ELSE 0 END) as tidak_ditemukan,
                SUM(CASE WHEN hasil = 'ditemukan' AND id_kondisi IS NOT NULL AND (id_kondisi_buku IS NULL OR id_kondisi <> id_kondisi_buku) THEN 1 ELSE 0 END) as kondisi_berubah,
                SUM(CASE WHEN hasil = 'ditemukan' AND id_lokasi IS NOT NULL AND (id_lokasi_buku IS NULL OR id_lokasi <> id_lokasi_buku) THEN 1 ELSE 0 END) as pindah_lokasi")
            ->toBase()
            ->first();

        $target = $this->isBerjalan()
            ? $this->queryTarget()->count()
            : (int) $detail->dicek; // setelah selesai, semua target sudah tercatat

        return [
            'target' => $target,
            'dicek' => (int) $detail->dicek,
            'belum' => max(0, $target - (int) $detail->dicek),
            'ditemukan' => (int) $detail->ditemukan,
            'tidak_ditemukan' => (int) $detail->tidak_ditemukan,
            'kondisi_berubah' => (int) $detail->kondisi_berubah,
            'pindah_lokasi' => (int) $detail->pindah_lokasi,
        ];
    }

    public function detail()
    {
        return $this->hasMany(SensusDetail::class, 'id_sensus');
    }

    public function dinas()
    {
        return $this->belongsTo(Dinas::class, 'id_dinas');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'id_bidang');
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
