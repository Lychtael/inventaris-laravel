<?php

namespace Database\Seeders;

use App\Models\Kondisi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KondisiSeeder extends Seeder
{
    /**
     * Keadaan barang standar Buku Inventaris: B / KB / RB.
     */
    public function run(): void
    {
        foreach (Kondisi::KODE_STANDAR as $kode => $nama) {
            DB::table('kondisi')->updateOrInsert(
                ['kode' => $kode],
                ['nama_kondisi' => $nama, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
