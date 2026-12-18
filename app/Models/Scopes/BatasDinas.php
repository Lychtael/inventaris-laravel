<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Validation\Rule;

/**
 * Membatasi data ke dinas milik user yang sedang login.
 *
 * Hanya berlaku untuk user non-admin yang punya id_dinas; admin, user tanpa
 * dinas, konsol, dan queue (tanpa login) melihat semua data.
 */
class BatasDinas implements Scope
{
    /** @param string $kolom kolom dinas pada tabel model, mis. "barang.id_dinas" */
    public function __construct(private string $kolom)
    {
    }

    public function apply(Builder $builder, Model $model): void
    {
        $dinas = self::dinasUser();
        if ($dinas !== null) {
            $builder->where($this->kolom, $dinas);
        }
    }

    /**
     * Aturan validasi id_dinas / id_bidang yang menolak dinas lain bagi user
     * terbatas (rule exists membaca tabel langsung, tanpa global scope).
     */
    public static function aturanDinas(string $wajib = 'required'): array
    {
        $dinas = self::dinasUser();

        return [
            'id_dinas' => [$wajib, Rule::exists('dinas', 'id')->when($dinas, fn ($r) => $r->where('id', $dinas))],
            'id_bidang' => [$wajib, Rule::exists('bidang', 'id')->when($dinas, fn ($r) => $r->where('id_dinas', $dinas))],
        ];
    }

    /**
     * Scope untuk tabel turunan aset (peminjaman, mutasi, kendaraan): batasi
     * lewat relasi barang, yang sudah memakai scope dinas.
     */
    public static function lewatBarang(): \Closure
    {
        return function (Builder $builder) {
            if (self::dinasUser() !== null) {
                $builder->whereHas('barang', fn ($b) => $b->withTrashed());
            }
        };
    }

    /** id_dinas yang membatasi user login, atau null bila tidak dibatasi. */
    public static function dinasUser(): ?int
    {
        $user = auth()->user();

        return $user instanceof User ? $user->dinasTerbatas() : null;
    }
}
