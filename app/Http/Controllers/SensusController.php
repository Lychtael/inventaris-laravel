<?php

namespace App\Http\Controllers;

use App\Laporan\DokumenLaporan;
use App\Laporan\EksporExcel;
use App\Laporan\FilterLaporan;
use App\Laporan\Tabel;
use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\Kondisi;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\Sensus;
use App\Models\Scopes\BatasDinas;
use App\Models\SensusDetail;
use App\Models\StatusAset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Sensus / inventarisasi fisik aset: sesi per periode, pencatatan temuan per
 * aset (dari daftar atau scan QR), penyelesaian, penerapan hasil ke data aset,
 * dan berita acara.
 */
class SensusController extends Controller
{
    public function index()
    {
        $sensus = Sensus::with(['dinas', 'bidang', 'lokasi', 'user'])->latest('tanggal_mulai')->latest('id')->get();

        return view('sensus.index', ['daftar_sensus' => $sensus]);
    }

    public function create()
    {
        return view('sensus.create', [
            'dinas_list' => Dinas::orderBy('nama_dinas')->get(),
            'bidang_list' => Bidang::orderBy('nama_bidang')->get(),
            'lokasi_list' => Lokasi::orderBy('nama_lokasi')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(BatasDinas::aturanDinas('nullable') + [
            'nama' => 'required|string|max:150',
            'tanggal_mulai' => 'required|date',
            'id_lokasi' => 'nullable|exists:lokasi,id',
            'catatan' => 'nullable|string|max:2000',
        ]);

        // User dinas selalu menyensus dinasnya sendiri
        $data['id_dinas'] = BatasDinas::dinasUser() ?? ($data['id_dinas'] ?? null);

        $sensus = Sensus::create($data + ['status' => Sensus::BERJALAN, 'id_user' => Auth::id()]);
        $this->catatLog('CREATE', "Memulai sensus \"{$sensus->nama}\" ({$sensus->cakupan}).");

        return redirect()->route('sensus.show', $sensus)->with('success', 'Sensus dimulai. Catat temuan dari daftar di bawah atau lewat scan QR label.');
    }

    public function show(Request $request, Sensus $sensus)
    {
        $sensus->load(['dinas', 'bidang', 'lokasi']);
        $filter = $request->validate([
            'hasil' => 'nullable|in:belum,ditemukan,tidak_ditemukan',
            'id_lokasi' => 'nullable|integer',
            'q' => 'nullable|string|max:100',
        ]);

        // Selama berjalan daftar mengikuti cakupan; setelah selesai, hanya yang tercatat
        $basis = $sensus->isBerjalan()
            ? $sensus->queryTarget()
            : Barang::withTrashed()->whereIn('barang.id', $sensus->detail()->select('id_barang'));

        $aset = $basis
            ->leftJoin('sensus_detail', fn ($j) => $j->on('sensus_detail.id_barang', '=', 'barang.id')
                ->where('sensus_detail.id_sensus', '=', $sensus->id))
            ->select('barang.*', 'sensus_detail.hasil as hasil_sensus', 'sensus_detail.dicek_pada as dicek_pada')
            ->with(['kondisi', 'lokasi'])
            ->when($filter['hasil'] ?? null, fn ($q, $hasil) => $hasil === 'belum'
                ? $q->whereNull('sensus_detail.id')
                : $q->where('sensus_detail.hasil', $hasil))
            ->when($filter['id_lokasi'] ?? null, fn ($q, $id) => $q->where('barang.id_lokasi', $id))
            ->when($filter['q'] ?? null, fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('barang.nama_barang', 'like', "%{$kata}%")
                ->orWhere('barang.kode_barang', 'like', "%{$kata}%")
                ->orWhere('barang.register', 'like', "%{$kata}%")))
            ->orderBy('barang.id_lokasi')->orderBy('barang.kode_barang')->orderBy('barang.register')
            ->paginate(50)
            ->withQueryString();

        return view('sensus.show', [
            'sensus' => $sensus,
            'ringkasan' => $sensus->ringkasan(),
            'aset' => $aset,
            'filter' => $filter,
            'lokasi_list' => Lokasi::orderBy('nama_lokasi')->get(),
            'pegawai_list' => Pegawai::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    /** Form pencatatan rinci untuk satu aset (kondisi / lokasi berbeda, catatan). */
    public function cek(Sensus $sensus, Barang $barang)
    {
        abort_unless($sensus->mencakup($barang), 404);

        return view('sensus.cek', [
            'sensus' => $sensus,
            'barang' => $barang->load(['kondisi', 'lokasi', 'pengguna']),
            'detail' => $sensus->detail()->where('id_barang', $barang->id)->first(),
            'kondisi_list' => Kondisi::orderBy('id')->get(),
            'lokasi_list' => Lokasi::orderBy('nama_lokasi')->get(),
        ]);
    }

    public function catat(Request $request, Sensus $sensus, Barang $barang)
    {
        if (! $sensus->isBerjalan()) {
            return back()->with('error', 'Sensus ini sudah selesai.');
        }
        abort_unless($sensus->mencakup($barang), 404);

        $data = $request->validate([
            'hasil' => 'required|in:' . SensusDetail::DITEMUKAN . ',' . SensusDetail::TIDAK_DITEMUKAN,
            'id_kondisi' => 'nullable|exists:kondisi,id',
            'id_lokasi' => 'nullable|exists:lokasi,id',
            'label_terpasang' => 'nullable|boolean',
            'catatan' => 'nullable|string|max:255',
            'kembali' => 'nullable|string',
        ]);

        $detail = SensusDetail::firstOrNew(['id_sensus' => $sensus->id, 'id_barang' => $barang->id]);
        if (! $detail->exists) {
            // Data buku dicatat sekali, saat pertama kali dicek
            $detail->id_kondisi_buku = $barang->id_kondisi;
            $detail->id_lokasi_buku = $barang->id_lokasi;
        }
        $ditemukan = $data['hasil'] === SensusDetail::DITEMUKAN;
        $detail->fill([
            'hasil' => $data['hasil'],
            'id_kondisi' => $ditemukan ? ($data['id_kondisi'] ?? null) : null,
            'id_lokasi' => $ditemukan ? ($data['id_lokasi'] ?? null) : null,
            'label_terpasang' => $ditemukan && $request->has('label_terpasang') ? $request->boolean('label_terpasang') : null,
            'catatan' => $data['catatan'] ?? null,
            'id_user' => Auth::id(),
            'dicek_pada' => now(),
        ])->save();

        $pesan = "{$barang->nama_barang} ({$barang->kode_barang} / {$barang->register}) dicatat: "
            . ($ditemukan ? 'ditemukan' : 'tidak ditemukan') . '.';

        // Kembali ke halaman asal (daftar sensus atau halaman aset hasil scan)
        $kembali = $data['kembali'] ?? null;
        if ($kembali && str_starts_with($kembali, url('/'))) {
            return redirect()->to($kembali)->with('success', $pesan);
        }

        return redirect()->route('sensus.show', $sensus)->with('success', $pesan);
    }

    /** Batalkan catatan untuk satu aset (salah pencet). */
    public function batal(Sensus $sensus, Barang $barang)
    {
        if ($sensus->isBerjalan()) {
            $sensus->detail()->where('id_barang', $barang->id)->delete();
        }

        return back()->with('success', 'Catatan sensus untuk aset ini dibatalkan.');
    }

    /** Selesaikan sensus: aset sasaran yang belum dicek dicatat tidak ditemukan. */
    public function selesai(Sensus $sensus)
    {
        if (! $sensus->isBerjalan()) {
            return back()->with('error', 'Sensus ini sudah selesai.');
        }

        $jumlahBelum = 0;
        DB::transaction(function () use ($sensus, &$jumlahBelum) {
            $sensus->queryTarget()
                ->whereNotIn('id', $sensus->detail()->select('id_barang'))
                ->select(['id', 'id_kondisi', 'id_lokasi'])
                ->chunkById(500, function ($daftar) use ($sensus, &$jumlahBelum) {
                    $sekarang = now();
                    SensusDetail::insert($daftar->map(fn (Barang $b) => [
                        'id_sensus' => $sensus->id,
                        'id_barang' => $b->id,
                        'hasil' => SensusDetail::TIDAK_DITEMUKAN,
                        'id_kondisi_buku' => $b->id_kondisi,
                        'id_lokasi_buku' => $b->id_lokasi,
                        'catatan' => 'Tidak dicek sampai sensus selesai',
                        'id_user' => Auth::id(),
                        'dicek_pada' => $sekarang,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ])->all());
                    $jumlahBelum += $daftar->count();
                });

            $sensus->update(['status' => Sensus::SELESAI, 'tanggal_selesai' => now()->toDateString()]);
        });

        $this->catatLog('UPDATE', "Menyelesaikan sensus \"{$sensus->nama}\"; {$jumlahBelum} aset yang belum dicek dicatat tidak ditemukan.");

        return redirect()->route('sensus.show', $sensus)
            ->with('success', "Sensus selesai. {$jumlahBelum} aset yang belum dicek dicatat tidak ditemukan.");
    }

    /**
     * Terapkan hasil ke data aset: kondisi dan lokasi temuan, label terpasang,
     * dan (opsional) status "Hilang" untuk aset yang tidak ditemukan.
     */
    public function terapkan(Request $request, Sensus $sensus)
    {
        if ($sensus->isBerjalan() || $sensus->diterapkan_pada) {
            return back()->with('error', 'Hasil hanya bisa diterapkan sekali, setelah sensus selesai.');
        }

        $tandaiHilang = $request->boolean('tandai_hilang');
        $jumlah = ['kondisi' => 0, 'lokasi' => 0, 'label' => 0, 'hilang' => 0];

        DB::transaction(function () use ($sensus, $tandaiHilang, &$jumlah) {
            $statusHilang = $tandaiHilang ? StatusAset::firstOrCreate(['nama_status' => 'Hilang'])->id : null;

            $sensus->detail()->with('barang')->chunkById(200, function ($daftar) use ($statusHilang, &$jumlah) {
                foreach ($daftar as $detail) {
                    $barang = $detail->barang;
                    if (! $barang || $barang->trashed()) {
                        continue;
                    }
                    if ($detail->hasil === SensusDetail::TIDAK_DITEMUKAN) {
                        if ($statusHilang) {
                            $barang->id_status_aset = $statusHilang;
                            $jumlah['hilang']++;
                        }
                    } else {
                        if ($detail->id_kondisi && $detail->id_kondisi != $barang->id_kondisi) {
                            $barang->id_kondisi = $detail->id_kondisi;
                            $jumlah['kondisi']++;
                        }
                        if ($detail->id_lokasi && $detail->id_lokasi != $barang->id_lokasi) {
                            $barang->id_lokasi = $detail->id_lokasi; // riwayat lokasi tercatat otomatis
                            $jumlah['lokasi']++;
                        }
                        if ($detail->label_terpasang && ! $barang->sudah_label) {
                            $barang->sudah_label = true;
                            $barang->tanggal_label = $detail->dicek_pada?->toDateString();
                            $jumlah['label']++;
                        }
                    }
                    $barang->save();
                }
            });

            $sensus->update(['diterapkan_pada' => now()]);
        });

        $ringkasan = "Hasil sensus \"{$sensus->nama}\" diterapkan: {$jumlah['kondisi']} kondisi, {$jumlah['lokasi']} lokasi, "
            . "{$jumlah['label']} label" . ($tandaiHilang ? ", {$jumlah['hilang']} aset ditandai Hilang" : '') . '.';
        $this->catatLog('UPDATE', $ringkasan);

        return redirect()->route('sensus.show', $sensus)->with('success', $ringkasan);
    }

    public function destroy(Sensus $sensus)
    {
        if (! $sensus->isBerjalan()) {
            return back()->with('error', 'Sensus yang sudah selesai tidak bisa dihapus karena menjadi dasar berita acara.');
        }
        $nama = $sensus->nama;
        $sensus->delete();
        $this->catatLog('DELETE', "Menghapus sesi sensus \"{$nama}\".");

        return redirect()->route('sensus.index')->with('success', "Sensus \"{$nama}\" dihapus.");
    }

    /** Berita acara hasil sensus: cetak (HTML) atau Excel. */
    public function beritaAcara(Request $request, Sensus $sensus)
    {
        $filter = FilterLaporan::dariRequest($request);
        $sensus->load(['dinas', 'bidang', 'lokasi']);
        $detail = $sensus->detail()
            ->with(['barang.lokasi', 'barang.kondisi', 'kondisi', 'lokasi', 'kondisiBuku', 'lokasiBuku'])
            ->get()
            ->sortBy(fn (SensusDetail $d) => [$d->barang?->kode_barang, $d->barang?->register])
            ->values();

        $ringkasan = $sensus->ringkasan();
        $nilai = fn ($daftar) => $daftar->sum(fn (SensusDetail $d) => (float) $d->barang?->harga);
        $tidakDitemukan = $detail->where('hasil', SensusDetail::TIDAK_DITEMUKAN)->values();
        $kondisiBerubah = $detail->filter->kondisiBerubah()->values();
        $lokasiBerubah = $detail->filter->lokasiBerubah()->values();
        $label = fn ($kondisi) => $kondisi?->kode ?: $kondisi?->nama_kondisi;

        $tabelRingkasan = Tabel::dariKolom([
            ['judul' => 'No', 'nilai' => fn ($r, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5],
            ['judul' => 'Uraian', 'nilai' => fn ($r) => $r[0], 'lebar' => 40],
            ['judul' => 'Jumlah (unit)', 'nilai' => fn ($r) => $r[1], 'format' => Tabel::ANGKA, 'lebar' => 12],
            ['judul' => 'Nilai Perolehan (Rp)', 'nilai' => fn ($r) => $r[2], 'format' => Tabel::UANG, 'lebar' => 20],
        ], [
            ['Aset sasaran sensus', $ringkasan['target'], $nilai($detail)],
            ['Ditemukan', $ringkasan['ditemukan'], $nilai($detail->where('hasil', SensusDetail::DITEMUKAN))],
            ['Tidak ditemukan', $ringkasan['tidak_ditemukan'], $nilai($tidakDitemukan)],
            ['Ditemukan dengan kondisi berbeda dari buku', $ringkasan['kondisi_berubah'], $nilai($kondisiBerubah)],
            ['Ditemukan di lokasi berbeda dari buku', $ringkasan['pindah_lokasi'], $nilai($lokasiBerubah)],
        ], 'A. Ringkasan Hasil');
        $tabelRingkasan->nomorKolom = false;

        $kolomAset = [
            ['judul' => 'No', 'nilai' => fn ($d, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5],
            ['judul' => 'Kode Barang', 'nilai' => fn (SensusDetail $d) => $d->barang?->kode_barang, 'lebar' => 20],
            ['judul' => 'Register', 'nilai' => fn (SensusDetail $d) => $d->barang?->register, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Nama Barang', 'nilai' => fn (SensusDetail $d) => $d->barang?->nama_barang, 'lebar' => 26],
            ['judul' => 'Merk / Type', 'nilai' => fn (SensusDetail $d) => $d->barang?->merk_type, 'lebar' => 18],
            ['judul' => 'Tahun', 'nilai' => fn (SensusDetail $d) => $d->barang?->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 7],
        ];
        $catatan = ['judul' => 'Catatan', 'nilai' => fn (SensusDetail $d) => $d->catatan, 'lebar' => 24];

        $tabel = [
            $tabelRingkasan,
            Tabel::dariKolom(array_merge($kolomAset, [
                ['judul' => 'Lokasi Menurut Buku', 'nilai' => fn (SensusDetail $d) => $d->lokasiBuku?->nama_lokasi, 'lebar' => 20],
                ['judul' => 'Harga (Rp)', 'nilai' => fn (SensusDetail $d) => (float) $d->barang?->harga, 'format' => Tabel::UANG, 'lebar' => 16, 'total' => true],
                $catatan,
            ]), $tidakDitemukan, 'B. Aset Tidak Ditemukan'),
            Tabel::dariKolom(array_merge($kolomAset, [
                ['judul' => 'Kondisi Buku', 'nilai' => fn (SensusDetail $d) => $label($d->kondisiBuku), 'format' => Tabel::TENGAH, 'lebar' => 9],
                ['judul' => 'Kondisi Hasil Sensus', 'nilai' => fn (SensusDetail $d) => $label($d->kondisi), 'format' => Tabel::TENGAH, 'lebar' => 9],
                $catatan,
            ]), $kondisiBerubah, 'C. Aset dengan Kondisi Berbeda'),
            Tabel::dariKolom(array_merge($kolomAset, [
                ['judul' => 'Lokasi Menurut Buku', 'nilai' => fn (SensusDetail $d) => $d->lokasiBuku?->nama_lokasi, 'lebar' => 20],
                ['judul' => 'Lokasi Hasil Sensus', 'nilai' => fn (SensusDetail $d) => $d->lokasi?->nama_lokasi, 'lebar' => 20],
                $catatan,
            ]), $lokasiBerubah, 'D. Aset di Lokasi Berbeda'),
        ];

        $periode = $sensus->tanggal_mulai->locale('id')->translatedFormat('j F Y')
            . ' s/d ' . ($sensus->tanggal_selesai?->locale('id')->translatedFormat('j F Y') ?? 'sekarang (belum selesai)');

        $dokumen = new DokumenLaporan(
            judul: 'BERITA ACARA HASIL SENSUS BARANG MILIK DAERAH',
            identitas: array_filter([
                'Nama Kegiatan' => $sensus->nama,
                'Cakupan' => $sensus->cakupan,
                'Periode' => $periode,
                'No. Kode Lokasi' => $sensus->dinas?->kode_lokasi,
            ]),
            tabel: $tabel,
            tandaTangan: $filter->tandaTangan(),
            namaSheet: 'Berita Acara Sensus',
            catatan: $sensus->isBerjalan() ? 'Sensus masih berjalan; aset yang belum dicek belum masuk daftar "tidak ditemukan".' : null,
        );

        if ($request->input('format') === 'xlsx') {
            return EksporExcel::unduh([$dokumen], 'BERITA_ACARA_SENSUS_' . $sensus->id, $filter->kertas);
        }

        return view('laporan.cetak', [
            'dokumen' => [$dokumen],
            'judul_halaman' => 'Berita Acara Sensus',
            'kertas' => $filter->kertas,
            'url_excel' => route('sensus.beritaAcara', ['sensus' => $sensus] + FilterLaporan::parameterDari($request) + ['format' => 'xlsx']),
        ]);
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'sensus',
            'keterangan' => $keterangan,
        ]);
    }
}
