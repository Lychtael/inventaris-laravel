<?php

use App\Imports\PembacaKendaraan;
use App\Models\Kendaraan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Baris tiruan sheet KENDARAAN (lampiran SK) dengan struktur aslinya. */
function sheetKendaraan(): array
{
    return [
        [null, null, null, null, null, null, 'LAMPIRAN I :', 'SURAT KEPUTUSAN KEPALA DINAS'],
        [null, null, null, null, null, null, null, 'Nomor', ': 028/08-2019'],
        [],
        [],
        ['DAFTAR PENANGGUNG JAWAB KENDARAAN DINAS DAN KENDARAAN OPERASIONAL'],
        [],
        ['RODA 4 (EMPAT)'],
        ['NO', 'PENANGGUNGJAWAB', 'JABATAN', 'KENDARAAN DINAS DAN KENDARAAN OPERASIONAL'],
        [null, null, null, 'MERK/TYPE', 'NO POLISI', 'TAHUN PEMBUATAN', 'WARNA', 'ISI SILINDER', 'NO.RANGKA', 'NO.MESIN', 'NO.BPKB', 'NO.POLISI LAMA', 'MASA BERLAKU STNK', 'KETERANGAN'],
        [2.0, 'ELLY AGUSTINI, S.Kom.,MM', 'Sekretaris Dinas', 'TOYOTA / RUSH 1.5 G MT', 'D 1829 V', 2013.0, 'HITAM METALIK', '1495 CC',
            'MHFE2CJ2JDK037230', 'DDR0423', '-', '-', 44333.0, 'Kendaraan Jabatan', '19720813 199703 2 003'],
        ['RODA 2 (DUA)'],
        [1.0, 'MOHAMAD ANDRI ADRIANSAH, S.Sos', 'Kasie Tata Kelola', 'YAMAHA/45P (BYSON)', 'd  4877 v', 2014.0, 'PUTIH', '150 CC',
            'MH345P004EK277049', '45P287069', '-', '-', '14 Juni 2024', 'Kendaraan Jabatan'],
    ];
}

test('pembaca kendaraan mengenali header, jenis roda, NIP, dan tanggal STNK', function () {
    $hasil = (new PembacaKendaraan())->baca(sheetKendaraan());

    expect($hasil)->toHaveCount(2)
        ->and($hasil[0])->toMatchArray([
            'jenis_roda' => 4,
            'penanggung_jawab' => 'ELLY AGUSTINI, S.Kom.,MM',
            'jabatan' => 'Sekretaris Dinas',
            'nip' => '197208131997032003',
            'no_polisi' => 'D 1829 V',
            'no_polisi_lama' => null,
            'no_rangka' => 'MHFE2CJ2JDK037230',
            'tahun_pembuatan' => 2013,
            'masa_berlaku_stnk' => '2021-05-17',
            'peruntukan' => 'Kendaraan Jabatan',
        ])
        ->and($hasil[1])->toMatchArray(['jenis_roda' => 2, 'masa_berlaku_stnk' => '2024-06-14', 'nip' => null]);
});

test('impor kendaraan mencocokkan aset lewat nomor rangka dan mengisi penanggung jawab', function () {
    $rush = buatAset(['register' => '4', 'kode_barang' => '1.3.2.02.001.001.002', 'nama_barang' => 'Jeep',
        'nomor_spek' => 'MHFE2CJ2JDK037230DDR0423']);
    $motor = buatAset(['register' => '4', 'kode_barang' => '1.3.2.02.001.004.001', 'nama_barang' => 'Sepeda Motor',
        'nomor_spek' => 'MH345P004EK27704945P287069']);

    $buku = new Spreadsheet();
    $buku->getActiveSheet()->setTitle('KENDARAAN')->fromArray(sheetKendaraan());
    $path = tempnam(sys_get_temp_dir(), 'kend') . '.xlsx';
    (new Xlsx($buku))->save($path);

    $this->actingAs(User::factory()->create())
        ->post(route('kendaraan.import'), ['file' => new UploadedFile($path, 'kendaraan.xlsx', null, null, true)])
        ->assertRedirect(route('kendaraan.index'))
        ->assertSessionHas('success', fn ($pesan) => str_contains($pesan, '2 dari 2'));

    expect($rush->fresh()->kendaraan->no_polisi)->toBe('D 1829 V')
        ->and($rush->fresh()->pengguna->jabatan)->toBe('Sekretaris Dinas')
        ->and($rush->fresh()->pengguna->nip)->toBe('197208131997032003')
        ->and($motor->fresh()->kendaraan->no_polisi)->toBe('D 4877 V')
        ->and($motor->fresh()->kendaraan->jenis_roda)->toBe(2);
});

test('status STNK dihitung dari masa berlaku', function () {
    Carbon::setTestNow('2024-07-01');

    expect((new Kendaraan(['masa_berlaku_stnk' => '2024-06-30']))->status_stnk)->toBe('lewat')
        ->and((new Kendaraan(['masa_berlaku_stnk' => '2024-07-20']))->status_stnk)->toBe('segera')
        ->and((new Kendaraan(['masa_berlaku_stnk' => '2025-01-01']))->status_stnk)->toBe('berlaku')
        ->and((new Kendaraan())->status_stnk)->toBeNull();

    Carbon::setTestNow();
});

test('data kendaraan bisa diisi lewat form dan tampil di detail aset', function () {
    $aset = buatAset(['register' => '1', 'kode_barang' => '1.3.2.02.001.001.002']);

    $this->actingAs(User::factory()->create())
        ->put(route('kendaraan.update', $aset), ['no_polisi' => 'd 1834 v', 'jenis_roda' => 4, 'masa_berlaku_stnk' => '2025-12-17'])
        ->assertRedirect(route('barang.show', $aset));

    $this->get(route('barang.show', $aset))->assertSee('D 1834 V')->assertSee('17 Desember 2025');
    $this->get(route('kendaraan.index'))->assertOk()->assertSee('D 1834 V');
});

test('laporan daftar penanggung jawab kendaraan dikelompokkan per roda', function () {
    $aset = buatAset(['register' => '1', 'kode_barang' => '1.3.2.02.001.001.002', 'merk_type' => 'KIJANG INNOVA']);
    $aset->kendaraan()->create(['jenis_roda' => 4, 'no_polisi' => 'D 1834 V']);

    $this->actingAs(User::factory()->create())
        ->get(route('laporan.tampil', ['jenis' => 'kendaraan', 'nomor_sk' => '028/08-2019']))
        ->assertOk()
        ->assertSeeInOrder(['DAFTAR PENANGGUNG JAWAB KENDARAAN', '028/08-2019', 'RODA 4 (EMPAT)', 'KIJANG INNOVA', 'D 1834 V']);
});
