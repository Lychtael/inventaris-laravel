<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'id_peran',
        'aktif',
        'id_dinas',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'aktif' => 'boolean',
    ];

    /** id_peran untuk Administrator (lihat PeranSeeder). */
    public const PERAN_ADMIN = 1;

    public function isAdmin(): bool
    {
        return (int) $this->id_peran === self::PERAN_ADMIN;
    }

    /**
     * Dinas yang boleh dilihat user ini, atau null bila boleh melihat semua
     * (admin, atau user yang belum diberi dinas).
     */
    public function dinasTerbatas(): ?int
    {
        return $this->isAdmin() || ! $this->id_dinas ? null : (int) $this->id_dinas;
    }

    public function dinas()
    {
        return $this->belongsTo(Dinas::class, 'id_dinas');
    }

    /**
     * Relasi: Satu User memiliki satu Peran
     */
    public function peran()
    {
        return $this->belongsTo(Peran::class, 'id_peran');
    }

    /**
     * Relasi: Satu User memiliki banyak LogAktivitas
     */
    public function logAktivitas()
    {
        // 'id_pengguna' adalah foreign key di tabel log
        return $this->hasMany(LogAktivitas::class, 'id_pengguna');
    }
}