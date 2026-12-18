<?php

use App\Models\Kondisi;

test('kode kondisi dikenali dari berbagai penulisan', function (?string $teks, ?string $kode) {
    expect(Kondisi::kodeDariTeks($teks))->toBe($kode);
})->with([
    ['B', 'B'],
    ['kb', 'KB'],
    [' RB ', 'RB'],
    ['Baik', 'B'],
    ['Kurang Baik', 'KB'],
    ['Rusak Berat (RB)', 'RB'],
    ['Baik (B)', 'B'],
    ['Hilang', null],
    [null, null],
]);
