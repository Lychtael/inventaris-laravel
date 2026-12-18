<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Buat satu aset dengan data master hasil seeder; atribut bisa ditimpa.
 */
function buatAset(array $atribut = []): App\Models\Barang
{
    $bidang = App\Models\Bidang::first();

    return App\Models\Barang::create($atribut + [
        'id_dinas' => $bidang->id_dinas,
        'id_bidang' => $bidang->id,
        'id_jenis' => App\Models\JenisBarang::first()->id,
        'id_sumber' => App\Models\SumberBarang::first()->id,
        'id_kondisi' => App\Models\Kondisi::first()->id,
        'id_status_aset' => App\Models\StatusAset::where('nama_status', 'Tersedia')->value('id'),
        'nama_barang' => 'Laptop Uji',
        'kode_barang' => '1.3.2.10.01.02.001',
    ]);
}
