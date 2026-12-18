<?php

use App\Jobs\ProcessAsetImport;

test('angka dari sel excel dipakai apa adanya', function () {
    expect(ProcessAsetImport::parseAngka(349200.5))->toBe(349200.5)
        ->and(ProcessAsetImport::parseAngka(44697600))->toBe(44697600.0);
});

test('teks harga format indonesia dibaca benar', function (string $teks, float $hasil) {
    expect(ProcessAsetImport::parseAngka($teks))->toBe($hasil);
})->with([
    ['Rp 44.697.600', 44697600.0],
    ['349.200,00', 349200.0],
    ['349.200', 349200.0],
    ['349200.5', 349200.5],
    ['1.250.000,75', 1250000.75],
]);

test('sel kosong atau strip jadi nol', function () {
    expect(ProcessAsetImport::parseAngka(''))->toBe(0.0)
        ->and(ProcessAsetImport::parseAngka('-'))->toBe(0.0)
        ->and(ProcessAsetImport::parseAngka(null))->toBe(0.0);
});
