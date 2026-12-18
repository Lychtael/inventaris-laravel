<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    use HasFactory;

    protected $table = 'log_aktivitas';
    const CREATED_AT = 'dibuat_pada';
    const UPDATED_AT = null;

    /** Kolom yang tidak perlu dicatat sebagai perubahan. */
    private const ABAIKAN = ['updated_at', 'created_at', 'deleted_at'];

    protected $casts = [
        'dibuat_pada' => 'datetime',
        'nilai_lama' => 'array',
        'nilai_baru' => 'array',
    ];

    protected $fillable = [
        'id_pengguna',
        'aksi',
        'tabel',
        'id_record',
        'keterangan',
        'nilai_lama',
        'nilai_baru',
        'ip_address',
    ];

    protected static function booted(): void
    {
        // Lengkapi otomatis untuk semua pencatatan (termasuk yang lama)
        static::creating(function (self $log) {
            $log->id_pengguna ??= auth()->id();
            if ($log->ip_address === null && ! app()->runningInConsole()) {
                $log->ip_address = request()->ip();
            }
        });
    }

    /**
     * Catat perubahan sebuah model beserta nilai sebelum dan sesudahnya.
     * Dipanggil dari event "updated" model, jadi semua jalur perubahan
     * (form, mutasi, sensus, impor kendaraan) ikut tercatat.
     */
    public static function catatPerubahan(Model $model, string $keterangan): ?self
    {
        $baru = collect($model->getChanges())->except(self::ABAIKAN);
        if ($baru->isEmpty()) {
            return null;
        }
        $lama = $baru->keys()->mapWithKeys(fn ($kolom) => [$kolom => $model->getRawOriginal($kolom)]);

        return self::create([
            'aksi' => 'UBAH',
            'tabel' => $model->getTable(),
            'id_record' => $model->getKey(),
            'keterangan' => $keterangan,
            'nilai_lama' => $lama->all(),
            'nilai_baru' => $baru->all(),
        ]);
    }

    /** Daftar perubahan [kolom, lama, baru] untuk ditampilkan. */
    public function getRincianPerubahanAttribute(): array
    {
        $lama = $this->nilai_lama ?? [];
        $baru = $this->nilai_baru ?? [];

        return collect(array_keys($lama + $baru))
            ->map(fn ($kolom) => [$kolom, $lama[$kolom] ?? null, $baru[$kolom] ?? null])
            ->all();
    }

    /** Kolom relasi aset -> [model, kolom nama] agar log menampilkan nama, bukan id. */
    private const RELASI = [
        'id_dinas' => [Dinas::class, 'nama_dinas'],
        'id_bidang' => [Bidang::class, 'nama_bidang'],
        'id_jenis' => [JenisBarang::class, 'nama_jenis'],
        'id_sumber' => [SumberBarang::class, 'nama_sumber'],
        'id_kondisi' => [Kondisi::class, 'nama_kondisi'],
        'id_status_aset' => [StatusAset::class, 'nama_status'],
        'id_lokasi' => [Lokasi::class, 'nama_lokasi'],
        'id_pengguna' => [Pegawai::class, 'nama'],
    ];

    /** Nama kolom yang mudah dibaca: "id_kondisi" -> "Kondisi". */
    public static function namaKolom(string $kolom): string
    {
        return ucwords(str_replace('_', ' ', preg_replace('/^id_/', '', $kolom)));
    }

    /** Nilai untuk ditampilkan; id relasi diganti nama (tanpa scope dinas). */
    public static function tampilkanNilai(string $kolom, mixed $nilai): string
    {
        static $cache = [];

        if ($nilai === null || $nilai === '') {
            return '-';
        }
        if (isset(self::RELASI[$kolom])) {
            [$model, $nama] = self::RELASI[$kolom];
            $cache[$kolom][$nilai] ??= $model::withoutGlobalScopes()->whereKey($nilai)->value($nama) ?? "#{$nilai}";

            return $cache[$kolom][$nilai];
        }
        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }

        return is_scalar($nilai) ? (string) $nilai : json_encode($nilai, JSON_UNESCAPED_UNICODE);
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}
