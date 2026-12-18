<?php

use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\LampiranBarang;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(LampiranBarang::DISK));

test('foto dan dokumen bisa diunggah lalu dibuka', function () {
    $aset = buatAset(['register' => '1']);
    $this->actingAs(User::factory()->create());

    $this->post(route('lampiran.store', $aset), [
        'jenis' => 'foto',
        'berkas' => [UploadedFile::fake()->image('depan.jpg'), UploadedFile::fake()->image('samping.png')],
    ])->assertRedirect(route('barang.show', $aset));

    $lampiran = LampiranBarang::where('id_barang', $aset->id)->get();
    expect($lampiran)->toHaveCount(2)
        ->and($lampiran->first()->gambar)->toBeTrue();
    Storage::disk(LampiranBarang::DISK)->assertExists($lampiran->first()->path);

    $this->get(route('lampiran.show', $lampiran->first()))->assertOk();
    $this->get(route('barang.show', $aset))->assertSee('depan.jpg', false);
});

test('berkas selain gambar atau PDF ditolak', function () {
    $aset = buatAset(['register' => '1']);

    $this->actingAs(User::factory()->create())
        ->post(route('lampiran.store', $aset), [
            'jenis' => 'lainnya',
            'berkas' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
        ])->assertSessionHasErrors('berkas.0');

    expect(LampiranBarang::count())->toBe(0);
});

test('menghapus lampiran juga menghapus berkasnya', function () {
    $aset = buatAset(['register' => '1']);
    $this->actingAs(User::factory()->create());
    $this->post(route('lampiran.store', $aset), [
        'jenis' => 'sertifikat', 'berkas' => [UploadedFile::fake()->create('sertifikat.pdf', 200, 'application/pdf')],
    ]);
    $lampiran = LampiranBarang::first();

    $this->delete(route('lampiran.destroy', $lampiran))->assertRedirect(route('barang.show', $aset));

    expect(LampiranBarang::count())->toBe(0);
    Storage::disk(LampiranBarang::DISK)->assertMissing($lampiran->path);
});

test('lampiran aset dinas lain tidak bisa dibuka user dinas', function () {
    $dinas = Dinas::create(['nama_dinas' => 'Dinas Lain']);
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Lain', 'id_dinas' => $dinas->id]);
    $aset = buatAset(['register' => '1', 'id_dinas' => $dinas->id, 'id_bidang' => $bidang->id]);
    $this->actingAs(User::factory()->create());
    $this->post(route('lampiran.store', $aset), ['jenis' => 'foto', 'berkas' => [UploadedFile::fake()->image('a.jpg')]]);
    $lampiran = LampiranBarang::first();

    $userDinas = User::factory()->create(['id_peran' => 2, 'id_dinas' => Bidang::where('id_dinas', '!=', $dinas->id)->value('id_dinas')]);
    $this->actingAs($userDinas)->get(route('lampiran.show', $lampiran))->assertNotFound();
});
