<?php

namespace App\Laporan;

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\KodeBarang;
use App\Models\Kondisi;
use App\Models\Lokasi;

/**
 * Menyusun laporan resmi dari data aset. Setiap metode mengembalikan
 * daftar DokumenLaporan yang lalu dirender ke HTML (cetak) atau Excel.
 */
class PenyusunLaporan
{
    public const JENIS = [
        'buku-inventaris' => 'Buku Inventaris',
        'kib' => 'Kartu Inventaris Barang (KIB A-F)',
        'kir' => 'Kartu Inventaris Ruangan (KIR)',
        'rekap' => 'Rekapitulasi (per KIB, Bidang, Kode Barang)',
        'kendaraan' => 'Daftar Penanggung Jawab Kendaraan',
    ];

    public function __construct(private FilterLaporan $filter)
    {
    }

    /** @return DokumenLaporan[] */
    public function susun(string $jenis): array
    {
        return match ($jenis) {
            'buku-inventaris' => [$this->bukuInventaris()],
            'kib' => $this->kib(),
            'kir' => $this->kir(),
            'rekap' => [$this->rekap()],
            'kendaraan' => [$this->kendaraan()],
        };
    }

    /**
     * Buku Inventaris: 15 kolom seperti format di Excel pengurus barang,
     * satu baris per unit, urut kode barang lalu register.
     */
    public function bukuInventaris(): DokumenLaporan
    {
        $barang = $this->filter->queryBarang()
            ->orderByRaw('kode_barang IS NULL')->orderBy('kode_barang')->orderBy('register')->orderBy('id')
            ->get();

        $tabel = Tabel::dariKolom([
            ['grup' => 'NOMOR', 'judul' => 'Urut', 'nilai' => fn ($b, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 6],
            ['grup' => 'NOMOR', 'judul' => 'Kode Barang', 'nilai' => fn ($b) => $b->kode_barang, 'lebar' => 20],
            ['grup' => 'NOMOR', 'judul' => 'Register', 'nilai' => fn ($b) => $b->register, 'format' => Tabel::TENGAH, 'lebar' => 10],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'Nama / Jenis Barang', 'nilai' => fn ($b) => $b->nama_barang, 'lebar' => 28],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'Merk / Type', 'nilai' => fn ($b) => $b->merk_type, 'lebar' => 20],
            ['grup' => 'SPESIFIKASI BARANG', 'judul' => 'No. Sertifikat / No. Pabrik / No. Chasis / No. Mesin', 'nilai' => fn ($b) => $b->nomor_spek, 'lebar' => 18],
            ['judul' => 'Bahan', 'nilai' => fn ($b) => $b->bahan, 'lebar' => 10],
            ['judul' => 'Asal / Cara Perolehan Barang', 'nilai' => fn ($b) => $b->sumber?->nama_sumber, 'lebar' => 13],
            ['judul' => 'Tahun Pembelian', 'nilai' => fn ($b) => $b->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Ukuran Barang / Konstruksi (P, S, D)', 'nilai' => fn ($b) => $b->ukuran, 'lebar' => 11],
            ['judul' => 'Satuan', 'nilai' => fn ($b) => $b->satuan, 'format' => Tabel::TENGAH, 'lebar' => 8],
            ['judul' => 'Keadaan Barang (B / KB / RB)', 'nilai' => fn ($b) => self::keadaan($b), 'format' => Tabel::TENGAH, 'lebar' => 10],
            ['grup' => 'JUMLAH', 'judul' => 'Barang', 'nilai' => fn () => 1, 'format' => Tabel::ANGKA, 'lebar' => 8, 'total' => true],
            ['grup' => 'JUMLAH', 'judul' => 'Harga', 'nilai' => fn ($b) => (float) $b->harga, 'format' => Tabel::UANG, 'lebar' => 17, 'total' => true],
            ['judul' => 'Keterangan', 'nilai' => fn ($b) => $b->keterangan, 'lebar' => 22],
        ], $barang);

        return new DokumenLaporan(
            judul: 'BUKU INVENTARIS',
            identitas: $this->filter->identitas(),
            tabel: [$tabel],
            tandaTangan: $this->filter->tandaTangan(),
            namaSheet: 'Buku Inventaris',
        );
    }

    /**
     * KIB A-F. Bila filter KIB dipilih hanya kartu itu; bila tidak, satu kartu
     * (satu sheet Excel / satu halaman cetak) untuk tiap KIB yang punya aset.
     *
     * @return DokumenLaporan[]
     */
    public function kib(): array
    {
        $barang = $this->filter->queryBarang()
            ->whereNotNull('kib')
            ->orderBy('kode_barang')->orderBy('register')->orderBy('id')
            ->get()
            ->groupBy('kib');

        $daftarKib = $this->filter->kib ? [$this->filter->kib] : $barang->keys()->sort()->values()->all();
        // Tidak ada aset ber-KIB sama sekali: tetap tampilkan satu kartu kosong
        $daftarKib = $daftarKib ?: ['B'];

        $dokumen = [];
        foreach ($daftarKib as $kib) {
            $dokumen[] = new DokumenLaporan(
                judul: 'KARTU INVENTARIS BARANG (KIB) ' . $kib . ' - ' . mb_strtoupper(str_replace('KIB ' . $kib . ' - ', '', Barang::DAFTAR_KIB[$kib])),
                identitas: $this->filter->identitas(),
                tabel: [Tabel::dariKolom(KolomKib::untuk($kib), $barang->get($kib, collect()))],
                tandaTangan: $this->filter->tandaTangan(),
                namaSheet: 'KIB ' . $kib,
                catatan: 'Kolom yang belum tercatat di aplikasi dibiarkan kosong untuk dilengkapi.',
            );
        }

        return $dokumen;
    }

    /**
     * Kartu Inventaris Ruangan: satu kartu per lokasi (semua lokasi yang punya
     * aset, atau hanya lokasi yang dipilih), ditandatangani juga oleh
     * penanggung jawab ruangan.
     *
     * @return DokumenLaporan[]
     */
    public function kir(): array
    {
        $barangPerLokasi = $this->filter->queryBarang()
            ->whereNotNull('id_lokasi')
            ->orderBy('nama_barang')->orderBy('kode_barang')->orderBy('register')
            ->get()
            ->groupBy('id_lokasi');

        $lokasiList = Lokasi::with('penanggungJawab')
            ->whereIn('id', $this->filter->idLokasi ? [$this->filter->idLokasi] : $barangPerLokasi->keys())
            ->orderBy('nama_lokasi')
            ->get();

        $kolomKeadaan = fn (string $kode) => [
            'grup' => 'Keadaan Barang', 'judul' => match ($kode) {
                'B' => 'Baik (B)', 'KB' => 'Kurang Baik (KB)', 'RB' => 'Rusak Berat (RB)',
            },
            'nilai' => fn (Barang $b) => $b->kondisi?->kode === $kode ? 1 : null,
            'format' => Tabel::ANGKA, 'lebar' => 8, 'total' => true,
        ];

        $kolom = [
            ['judul' => 'No Urut', 'nilai' => fn ($b, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5],
            ['judul' => 'Nama Barang / Jenis Barang', 'nilai' => fn (Barang $b) => $b->nama_barang, 'lebar' => 26],
            ['judul' => 'Merk / Model', 'nilai' => fn (Barang $b) => $b->merk_type, 'lebar' => 20],
            ['judul' => 'No. Seri Pabrik', 'nilai' => fn (Barang $b) => $b->nomor_spek, 'lebar' => 14],
            ['judul' => 'Ukuran', 'nilai' => fn (Barang $b) => $b->ukuran, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Bahan', 'nilai' => fn (Barang $b) => $b->bahan, 'lebar' => 10],
            ['judul' => 'Tahun Pembuatan / Pembelian', 'nilai' => fn (Barang $b) => $b->tahun_pembelian, 'format' => Tabel::TENGAH, 'lebar' => 10],
            ['judul' => 'No. Kode Barang', 'nilai' => fn (Barang $b) => $b->kode_barang, 'lebar' => 20],
            ['judul' => 'Register', 'nilai' => fn (Barang $b) => $b->register, 'format' => Tabel::TENGAH, 'lebar' => 9],
            ['judul' => 'Harga Beli / Perolehan (Rp)', 'nilai' => fn (Barang $b) => (float) $b->harga, 'format' => Tabel::UANG, 'lebar' => 17, 'total' => true],
            $kolomKeadaan('B'),
            $kolomKeadaan('KB'),
            $kolomKeadaan('RB'),
            ['judul' => 'Keterangan Mutasi dll', 'nilai' => fn (Barang $b) => $b->keterangan, 'lebar' => 20],
        ];

        $dokumen = [];
        foreach ($lokasiList as $lokasi) {
            $identitas = $this->filter->identitas();
            unset($identitas['Lokasi']);
            $identitas += array_filter([
                'Ruangan' => $lokasi->nama_lokasi,
                'Kode Lokasi' => $lokasi->kode_lokasi,
                'Gedung / Lantai' => trim(implode(' / ', array_filter([$lokasi->gedung, $lokasi->lantai])), ' /'),
            ], fn ($v) => filled($v));

            $dokumen[] = new DokumenLaporan(
                judul: 'KARTU INVENTARIS RUANGAN (KIR)',
                identitas: $identitas,
                tabel: [Tabel::dariKolom($kolom, $barangPerLokasi->get($lokasi->id, collect()))],
                tandaTangan: $this->filter->tandaTangan([
                    $this->filter->penandaTangan('', 'Penanggung Jawab Ruangan', $lokasi->penanggungJawab),
                ]),
                namaSheet: $lokasi->nama_lokasi,
            );
        }

        return $dokumen;
    }

    /**
     * Rekapitulasi jumlah unit dan nilai: per KIB, per bidang, dan per kode
     * barang, dengan sebaran kondisi B/KB/RB. Dihitung dengan agregasi SQL.
     */
    public function rekap(): DokumenLaporan
    {
        $kondisiList = Kondisi::all()->sortBy(function (Kondisi $k) {
            $urutan = array_search($k->kode, array_keys(Kondisi::KODE_STANDAR), true);

            return $urutan === false ? 100 + $k->id : $urutan;
        })->values();

        $perKib = $this->agregat('kib');
        $perBidang = $this->agregat('id_bidang');
        $perKode = $this->agregat('kode_barang');

        $namaBidang = Bidang::pluck('nama_bidang', 'id');
        $uraianKode = KodeBarang::whereIn('kode', $perKode->keys()->filter())->pluck('uraian', 'kode');

        $tabelKib = $this->tabelRekap($kondisiList, 'KIB', $perKib->sortKeys(), fn ($kib) => $kib ?: '-',
            fn ($kib) => $kib ? str_replace("KIB {$kib} - ", '', Barang::DAFTAR_KIB[$kib] ?? $kib) : 'Belum diklasifikasi',
            'A. Rekapitulasi per Golongan (KIB)');
        $tabelBidang = $this->tabelRekap($kondisiList, 'Bidang', $perBidang->sortBy(fn ($v, $id) => $namaBidang[$id] ?? ''),
            null, fn ($id) => $namaBidang[$id] ?? '(tanpa bidang)', 'B. Rekapitulasi per Bidang');
        $tabelKode = $this->tabelRekap($kondisiList, 'Kode Barang', $perKode->sortKeys(), fn ($kode) => $kode ?: '-',
            fn ($kode) => $uraianKode[$kode] ?? $perKode[$kode]['nama'] ?? '-', 'C. Rekapitulasi per Kode Barang');

        return new DokumenLaporan(
            judul: 'REKAPITULASI BUKU INVENTARIS',
            identitas: $this->filter->identitas() + ($this->filter->kib ? ['KIB' => Barang::DAFTAR_KIB[$this->filter->kib]] : []),
            tabel: [$tabelKib, $tabelBidang, $tabelKode],
            tandaTangan: $this->filter->tandaTangan(),
            namaSheet: 'Rekapitulasi',
        );
    }

    /**
     * Jumlah unit per kondisi dan total nilai, dikelompokkan menurut satu kolom.
     *
     * @return \Illuminate\Support\Collection<string, array{unit: array<int, int>, total: int, nilai: float, nama: ?string}>
     */
    private function agregat(string $kolom): \Illuminate\Support\Collection
    {
        $baris = $this->filter->queryBarang()
            ->selectRaw("{$kolom} as grup, id_kondisi, COUNT(*) as unit, COALESCE(SUM(harga), 0) as nilai, MIN(nama_barang) as nama")
            ->groupBy($kolom, 'id_kondisi')
            ->toBase()
            ->get();

        $hasil = collect();
        foreach ($baris as $b) {
            $kunci = (string) $b->grup;
            $data = $hasil->get($kunci, ['unit' => [], 'total' => 0, 'nilai' => 0.0, 'nama' => $b->nama]);
            $data['unit'][$b->id_kondisi] = ($data['unit'][$b->id_kondisi] ?? 0) + (int) $b->unit;
            $data['total'] += (int) $b->unit;
            $data['nilai'] += (float) $b->nilai;
            $hasil->put($kunci, $data);
        }

        return $hasil;
    }

    private function tabelRekap($kondisiList, string $judulGrup, $data, ?callable $kode, callable $uraian, string $judul): Tabel
    {
        $kolom = [['judul' => 'No', 'nilai' => fn ($d, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5]];
        if ($kode) {
            $kolom[] = ['judul' => $judulGrup, 'nilai' => fn ($d) => $kode($d['kunci']), 'format' => Tabel::TENGAH, 'lebar' => 20];
        }
        $kolom[] = ['judul' => $kode ? 'Uraian' : $judulGrup, 'nilai' => fn ($d) => $uraian($d['kunci']), 'lebar' => 34];
        foreach ($kondisiList as $k) {
            $kolom[] = [
                'grup' => 'Jumlah Unit per Kondisi', 'judul' => $k->label,
                'nilai' => fn ($d) => $d['unit'][$k->id] ?? 0, 'format' => Tabel::ANGKA, 'lebar' => 10, 'total' => true,
            ];
        }
        $kolom[] = ['judul' => 'Jumlah Unit', 'nilai' => fn ($d) => $d['total'], 'format' => Tabel::ANGKA, 'lebar' => 10, 'total' => true];
        $kolom[] = ['judul' => 'Nilai Perolehan (Rp)', 'nilai' => fn ($d) => $d['nilai'], 'format' => Tabel::UANG, 'lebar' => 20, 'total' => true];

        $baris = $data->map(fn ($d, $kunci) => $d + ['kunci' => $kunci === '' ? null : $kunci])->values();

        $tabel = Tabel::dariKolom($kolom, $baris, $judul);
        $tabel->nomorKolom = false;

        return $tabel;
    }

    /**
     * Daftar Penanggung Jawab Kendaraan Dinas dan Operasional (lampiran SK),
     * dikelompokkan per jenis roda seperti format aslinya.
     */
    public function kendaraan(): DokumenLaporan
    {
        $barang = $this->filter->queryBarang()
            ->whereHas('kendaraan')
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->kendaraan->jenis_roda ?? 0) <=> ($a->kendaraan->jenis_roda ?? 0),
                fn ($a, $b) => $a->kendaraan->id <=> $b->kendaraan->id,
            ]);

        $kolom = [
            ['judul' => 'NO', 'nilai' => fn ($b, $no) => $no, 'format' => Tabel::TENGAH, 'lebar' => 5],
            ['judul' => 'PENANGGUNG JAWAB', 'nilai' => fn (Barang $b) => $b->pengguna?->nama, 'lebar' => 26],
            ['judul' => 'JABATAN', 'nilai' => fn (Barang $b) => $b->pengguna?->jabatan, 'lebar' => 20],
        ];
        $grup = 'KENDARAAN DINAS DAN KENDARAAN OPERASIONAL';
        foreach ([
            ['MERK / TYPE', fn (Barang $b) => $b->merk_type, 24, Tabel::TEKS],
            ['NO POLISI', fn (Barang $b) => $b->kendaraan->no_polisi, 11, Tabel::TENGAH],
            ['TAHUN PEMBUATAN', fn (Barang $b) => $b->kendaraan->tahun_pembuatan, 9, Tabel::TENGAH],
            ['WARNA', fn (Barang $b) => $b->kendaraan->warna, 13, Tabel::TEKS],
            ['ISI SILINDER', fn (Barang $b) => $b->kendaraan->isi_silinder, 9, Tabel::TENGAH],
            ['NO. RANGKA', fn (Barang $b) => $b->kendaraan->no_rangka, 20, Tabel::TEKS],
            ['NO. MESIN', fn (Barang $b) => $b->kendaraan->no_mesin, 14, Tabel::TEKS],
            ['NO. BPKB', fn (Barang $b) => $b->kendaraan->no_bpkb, 12, Tabel::TEKS],
            ['NO. POLISI LAMA', fn (Barang $b) => $b->kendaraan->no_polisi_lama, 11, Tabel::TENGAH],
            ['MASA BERLAKU STNK', fn (Barang $b) => $b->kendaraan->masa_berlaku_stnk?->locale('id')->translatedFormat('d F Y'), 14, Tabel::TENGAH],
            ['KETERANGAN', fn (Barang $b) => $b->kendaraan->peruntukan, 16, Tabel::TEKS],
        ] as [$judul, $nilai, $lebar, $format]) {
            $kolom[] = ['grup' => $grup, 'judul' => $judul, 'nilai' => $nilai, 'lebar' => $lebar, 'format' => $format];
        }

        $namaGrup = [6 => 'RODA 6 ATAU LEBIH', 4 => 'RODA 4 (EMPAT)', 2 => 'RODA 2 (DUA)'];
        $tabel = $barang->groupBy(fn (Barang $b) => $b->kendaraan->jenis_roda ?? 0)
            ->map(fn ($daftar, $roda) => Tabel::dariKolom($kolom, $daftar, $namaGrup[$roda] ?? 'LAINNYA'))
            ->values()
            ->all();

        $identitas = ['SKPD' => $this->filter->identitas()['SKPD']];
        if ($this->filter->nomorSk) {
            $identitas['Nomor SK'] = $this->filter->nomorSk;
        }
        if ($this->filter->tanggalSk) {
            $identitas['Tanggal SK'] = $this->filter->tanggalSk->locale('id')->translatedFormat('j F Y');
        }

        return new DokumenLaporan(
            judul: 'DAFTAR PENANGGUNG JAWAB KENDARAAN DINAS DAN KENDARAAN OPERASIONAL',
            identitas: $identitas,
            tabel: $tabel ?: [Tabel::dariKolom($kolom, [])],
            // Lampiran SK ditandatangani kepala SKPD saja
            tandaTangan: [$this->filter->penandaTangan($this->filter->tempatTanggal(), $this->filter->jabatanMengetahui, $this->filter->mengetahui)],
            namaSheet: 'Kendaraan',
        );
    }

    /** Kode kondisi (B/KB/RB); kondisi tanpa kode ditampilkan dengan namanya. */
    public static function keadaan(Barang $barang): ?string
    {
        return $barang->kondisi?->kode ?: $barang->kondisi?->nama_kondisi;
    }
}
