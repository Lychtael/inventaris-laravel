<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Isi master minimum (peran, kondisi, status, dst.) setiap kali database
     * test di-refresh; users.id_peran wajib mengacu ke tabel peran.
     */
    protected bool $seed = true;

    protected string $seeder = \Database\Seeders\MasterDataSeeder::class;
}
