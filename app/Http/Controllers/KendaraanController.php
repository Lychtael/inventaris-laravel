<?php

namespace App\Http\Controllers;

use App\Imports\PembacaKendaraan;
use App\Models\Barang;
use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class KendaraanController extends Controller
{
    /** Catatan pencocokan perkiraan selama impor. */
    private array $perkiraan = [];

    /** Daftar kendaraan beserta status STNK. */
    public function index(Request $request)
    {
        $kendaraan = Kendaraan::with(['barang.pengguna', 'barang.kondisi'])
            ->whereHas('barang')
            ->when($request->input('stnk') === 'perlu', fn ($q) => $q->stnkPerluDiperpanjang())
            ->when($request->filled('roda'), fn ($q) => $q->where('jenis_roda', $request->integer('roda')))
            ->orderBy('jenis_roda', 'desc')->orderBy('no_polisi')
            ->get();

        // Aset alat angkutan yang belum punya data kendaraan
        $belumDilengkapi = Barang::where('kode_barang', 'like', Barang::KODE_ALAT_ANGKUTAN . '.%')
            ->doesntHave('kendaraan')
            ->orderBy('kode_barang')->orderBy('register')
            ->get();

        return view('kendaraan.index', [
            'kendaraan' => $kendaraan,
            'belum_dilengkapi' => $belumDilengkapi,
            'filter' => $request->only(['stnk', 'roda']),
        ]);
    }

    public function edit(Barang $barang)
    {
        return view('kendaraan.edit', [
            'barang' => $barang->load('kendaraan', 'pengguna'),
            'kendaraan' => $barang->kendaraan ?? new Kendaraan(),
        ]);
    }

    public function update(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'jenis_roda' => 'nullable|in:' . implode(',', array_keys(Kendaraan::DAFTAR_RODA)),
            'no_polisi' => 'nullable|string|max:20',
            'no_polisi_lama' => 'nullable|string|max:20',
            'no_rangka' => 'nullable|string|max:50',
            'no_mesin' => 'nullable|string|max:50',
            'no_bpkb' => 'nullable|string|max:50',
            'isi_silinder' => 'nullable|string|max:20',
            'warna' => 'nullable|string|max:50',
            'tahun_pembuatan' => 'nullable|integer|min:1900|max:2100',
            'masa_berlaku_stnk' => 'nullable|date',
            'peruntukan' => 'nullable|string|max:100',
        ]);

        $barang->kendaraan()->updateOrCreate([], $data);
        $this->catatLog('UPDATE', "Mengubah data kendaraan aset #{$barang->id} ({$barang->nama_barang}" . (filled($data['no_polisi'] ?? null) ? ', ' . $data['no_polisi'] : '') . ').');

        return redirect()->route('barang.show', $barang)->with('success', 'Data kendaraan disimpan.');
    }

    public function destroy(Barang $barang)
    {
        $barang->kendaraan()->delete();
        $this->catatLog('DELETE', "Menghapus data kendaraan aset #{$barang->id} ({$barang->nama_barang}).");

        return redirect()->route('barang.show', $barang)->with('success', 'Data kendaraan dihapus.');
    }

    public function importForm()
    {
        return view('kendaraan.import');
    }

    /**
     * Impor sheet "Daftar Penanggung Jawab Kendaraan". Tiap baris dicocokkan
     * ke aset lewat nomor rangka / mesin yang tercatat di kolom nomor_spek
     * (atau data kendaraan yang sudah ada); penanggung jawab menjadi pengguna aset.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xls,xlsx,csv,txt|max:10240',
            'nama_sheet' => 'nullable|string|max:100',
        ]);

        try {
            $buku = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $request->filled('nama_sheet')
                ? $buku->getSheetByName($request->input('nama_sheet'))
                : collect($buku->getAllSheets())->first(fn ($s) => preg_match('/kendaraan/i', $s->getTitle())) ?? $buku->getActiveSheet();
            if (! $sheet) {
                throw new RuntimeException('Sheet "' . $request->input('nama_sheet') . '" tidak ada. Sheet tersedia: ' . implode(', ', $buku->getSheetNames()) . '.');
            }

            $pembaca = new PembacaKendaraan();
            $dataKendaraan = $pembaca->baca($sheet->toArray(null, true, false, false));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'File tidak bisa dibaca. Pastikan formatnya XLS/XLSX.']);
        }

        // Kandidat: semua aset yang punya nomor_spek atau sudah punya data kendaraan
        $kandidat = Barang::with('kendaraan')
            ->where(fn ($q) => $q->whereNotNull('nomor_spek')->orWhereHas('kendaraan'))
            ->get();

        $peringatan = $pembaca->peringatan;
        $berhasil = 0;
        DB::transaction(function () use ($dataKendaraan, $kandidat, &$peringatan, &$berhasil) {
            foreach ($dataKendaraan as $data) {
                $barang = $this->cocokkan($data, $kandidat);
                if (! $barang) {
                    $peringatan[] = "Baris {$data['baris']} ({$data['merk_type']}, {$data['no_polisi']}): aset tidak ditemukan lewat nomor rangka/mesin.";
                    continue;
                }

                $barang->kendaraan()->updateOrCreate([], collect($data)->only([
                    'jenis_roda', 'no_polisi', 'no_polisi_lama', 'no_rangka', 'no_mesin', 'no_bpkb',
                    'isi_silinder', 'warna', 'tahun_pembuatan', 'masa_berlaku_stnk', 'peruntukan',
                ])->all());
                // Kandidat lain tidak boleh dicocokkan lagi ke aset yang sama
                $barang->setRelation('kendaraan', $barang->kendaraan()->first());

                if ($pegawai = Pegawai::cariAtauBuat($data['penanggung_jawab'])) {
                    $pegawai->fill(array_filter([
                        'jabatan' => $pegawai->jabatan ?: $data['jabatan'],
                        'nip' => $pegawai->nip ?: ($data['nip'] && ! Pegawai::where('nip', $data['nip'])->exists() ? $data['nip'] : null),
                    ]))->save();
                    if ($barang->id_pengguna !== $pegawai->id) {
                        $barang->update(['id_pengguna' => $pegawai->id]);
                    }
                }
                $berhasil++;
            }
        });

        $peringatan = array_merge($peringatan, $this->perkiraan);
        $ringkasan = "Impor data kendaraan: {$berhasil} dari " . count($dataKendaraan) . ' kendaraan dicocokkan ke aset.';
        $this->catatLog('IMPORT', $ringkasan . ($peringatan ? "\n- " . implode("\n- ", $peringatan) : ''));

        return redirect()->route('kendaraan.index')
            ->with('success', $ringkasan)
            ->with('peringatan_impor', $peringatan);
    }

    /** Cari aset untuk satu baris: data kendaraan yang sudah ada dulu, lalu nomor rangka/mesin di nomor_spek. */
    private function cocokkan(array $data, $kandidat): ?Barang
    {
        $rangka = Kendaraan::kunciNomor($data['no_rangka']);
        $mesin = Kendaraan::kunciNomor($data['no_mesin']);
        $polisi = Kendaraan::kunciNomor($data['no_polisi']);

        $sudahAda = $kandidat->first(fn (Barang $b) => $b->kendaraan && (
            ($rangka !== '' && Kendaraan::kunciNomor($b->kendaraan->no_rangka) === $rangka)
            || ($polisi !== '' && Kendaraan::kunciNomor($b->kendaraan->no_polisi) === $polisi)
        ));
        if ($sudahAda) {
            return $sudahAda;
        }

        $belumPunya = $kandidat->filter(fn (Barang $b) => ! $b->kendaraan);
        $satuSaja = function (callable $syarat) use ($belumPunya): ?Barang {
            $cocok = $belumPunya->filter(fn (Barang $b) => $syarat(Kendaraan::kunciNomor($b->nomor_spek)));

            return $cocok->count() === 1 ? $cocok->first() : null;
        };

        // 1. Cocok persis: nomor rangka atau mesin utuh ada di nomor_spek
        //    (nomor pendek terlalu mudah cocok secara kebetulan)
        foreach ([$rangka, $mesin] as $kunci) {
            if (strlen($kunci) >= 6 && ($barang = $satuSaja(fn ($spek) => str_contains($spek, $kunci)))) {
                return $barang;
            }
        }

        // 2. Perkiraan untuk salah ketik: awalan 12 karakter nomor rangka, atau
        //    kode pabrikan (3 karakter awal) + nomor seri (6 karakter akhir)
        if (strlen($rangka) >= 15) {
            $barang = $satuSaja(fn ($spek) => str_contains($spek, substr($rangka, 0, 12)))
                ?? $satuSaja(fn ($spek) => str_starts_with($spek, substr($rangka, 0, 3)) && str_contains($spek, substr($rangka, -6)));
            if ($barang) {
                $this->perkiraan[] = "Baris {$data['baris']} ({$data['no_polisi']}): dicocokkan secara perkiraan ke aset "
                    . "{$barang->kode_barang} / {$barang->register} karena nomor rangka di buku inventaris berbeda ({$barang->nomor_spek}). Mohon diperiksa.";

                return $barang;
            }
        }

        return null;
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'kendaraan',
            'keterangan' => $keterangan,
        ]);
    }
}
