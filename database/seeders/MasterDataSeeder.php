<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data master wajib tanpa akun user (dipakai juga oleh test).
 * Urutan penting: Dinas dulu, baru Bidang.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            DinasSeeder::class,
            BidangSeeder::class,
            JenisBarangSeeder::class,
            SumberBarangSeeder::class,
            KondisiSeeder::class,
            StatusAsetSeeder::class,
        ]);
    }
}
