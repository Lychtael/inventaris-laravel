<?php

namespace App\Laporan;

use App\Models\Scopes\BatasDinas;
use App\Models\Barang;
use App\Models\Bidang;
use App\Models\Dinas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Filter dan data penandatangan yang dipilih di halaman laporan.
 */
class FilterLaporan
{
    public ?int $idDinas;
    public ?int $idBidang;
    public ?int $idLokasi;
    public ?string $kib;
    public ?int $tahunDari;
    public ?int $tahunSampai;
    public string $kertas;
    public Carbon $tanggalTtd;
    public ?Pegawai $mengetahui;
    public string $jabatanMengetahui;
    public ?Pegawai $pengurus;
    public string $jabatanPengurus;
    public ?string $nomorSk;
    public ?Carbon $tanggalSk;
    public Carbon $periodeDari;
    public Carbon $periodeSampai;
    public int $tahunPenyusutan;

    public static function aturanValidasi(): array
    {
        return BatasDinas::aturanDinas('nullable') + [
            'id_lokasi' => 'nullable|exists:lokasi,id',
            'kib' => 'nullable|in:' . implode(',', array_keys(Barang::DAFTAR_KIB)),
            'tahun_dari' => 'nullable|integer|min:1900|max:2100',
            'tahun_sampai' => 'nullable|integer|min:1900|max:2100|gte:tahun_dari',
            'kertas' => 'nullable|in:A4,F4',
            'tanggal_ttd' => 'nullable|date',
            'id_mengetahui' => 'nullable|exists:pegawai,id',
            'jabatan_mengetahui' => 'nullable|string|max:150',
            'id_pengurus' => 'nullable|exists:pegawai,id',
            'jabatan_pengurus' => 'nullable|string|max:150',
            'nomor_sk' => 'nullable|string|max:100',
            'tanggal_sk' => 'nullable|date',
            'periode_dari' => 'nullable|date',
            'periode_sampai' => 'nullable|date|after_or_equal:periode_dari',
            'tahun_penyusutan' => 'nullable|integer|min:1900|max:2100',
        ];
    }

    public static function dariRequest(Request $request): self
    {
        $data = $request->validate(self::aturanValidasi());

        $f = new self();
        $f->idDinas = BatasDinas::dinasUser() ?? (isset($data['id_dinas']) ? (int) $data['id_dinas'] : null);
        $f->idBidang = isset($data['id_bidang']) ? (int) $data['id_bidang'] : null;
        $f->idLokasi = isset($data['id_lokasi']) ? (int) $data['id_lokasi'] : null;
        $f->kib = $data['kib'] ?? null;
        $f->tahunDari = isset($data['tahun_dari']) ? (int) $data['tahun_dari'] : null;
        $f->tahunSampai = isset($data['tahun_sampai']) ? (int) $data['tahun_sampai'] : null;
        $f->kertas = $data['kertas'] ?? 'F4';
        $f->tanggalTtd = isset($data['tanggal_ttd']) ? Carbon::parse($data['tanggal_ttd']) : Carbon::today();
        $f->mengetahui = isset($data['id_mengetahui']) ? Pegawai::find($data['id_mengetahui']) : null;
        $f->jabatanMengetahui = $data['jabatan_mengetahui'] ?? 'Kepala Dinas';
        $f->pengurus = isset($data['id_pengurus']) ? Pegawai::find($data['id_pengurus']) : null;
        $f->jabatanPengurus = $data['jabatan_pengurus'] ?? 'Pengurus Barang Pengguna';
        $f->nomorSk = $data['nomor_sk'] ?? null;
        $f->tanggalSk = isset($data['tanggal_sk']) ? Carbon::parse($data['tanggal_sk']) : null;
        // Periode laporan mutasi; bawaan: tahun berjalan
        $f->periodeDari = isset($data['periode_dari']) ? Carbon::parse($data['periode_dari']) : Carbon::today()->startOfYear();
        $f->periodeSampai = isset($data['periode_sampai']) ? Carbon::parse($data['periode_sampai']) : Carbon::today()->endOfYear()->startOfDay();
        $f->tahunPenyusutan = (int) ($data['tahun_penyusutan'] ?? Carbon::today()->year);

        return $f;
    }

    /** Query aset sesuai filter, dengan relasi yang dipakai laporan. */
    public function queryBarang(): Builder
    {
        return Barang::query()
            ->with(['kondisi', 'sumber', 'lokasi', 'pengguna', 'statusAset', 'referensiKode', 'kendaraan'])
            ->when($this->idDinas, fn ($q) => $q->where('id_dinas', $this->idDinas))
            ->when($this->idBidang, fn ($q) => $q->where('id_bidang', $this->idBidang))
            ->when($this->idLokasi, fn ($q) => $q->where('id_lokasi', $this->idLokasi))
            ->when($this->kib, fn ($q) => $q->where('kib', $this->kib))
            ->when($this->tahunDari, fn ($q) => $q->where('tahun_pembelian', '>=', $this->tahunDari))
            ->when($this->tahunSampai, fn ($q) => $q->where('tahun_pembelian', '<=', $this->tahunSampai));
    }

    /** Identitas di bawah judul laporan. */
    public function identitas(): array
    {
        $dinas = $this->idDinas ? Dinas::find($this->idDinas) : null;
        $identitas = [
            'Provinsi' => config('inventaris.provinsi'),
            'Kabupaten/Kota' => trim(preg_replace('/^PEMERINTAH\s+/i', '', config('inventaris.pemerintah'))),
            'SKPD' => $dinas?->nama_dinas ?? 'Semua SKPD',
            'No. Kode Lokasi' => $dinas?->kode_lokasi,
        ];
        if ($this->idBidang) {
            $identitas['Bidang'] = Bidang::find($this->idBidang)?->nama_bidang;
        }
        if ($this->idLokasi) {
            $identitas['Lokasi'] = Lokasi::find($this->idLokasi)?->nama_lokasi;
        }
        if ($this->tahunDari || $this->tahunSampai) {
            $identitas['Tahun Perolehan'] = ($this->tahunDari ?? '...') . ' s/d ' . ($this->tahunSampai ?? '...');
        }

        return array_filter($identitas, fn ($v) => filled($v));
    }

    /**
     * Blok tanda tangan standar: "Mengetahui, Kepala" di kiri dan pengurus barang di kanan.
     * Penanda tangan tambahan (mis. penanggung jawab ruangan di KIR) disisipkan di tengah.
     */
    public function tandaTangan(array $tambahan = []): array
    {
        return array_merge(
            [$this->penandaTangan('MENGETAHUI', $this->jabatanMengetahui, $this->mengetahui)],
            $tambahan,
            [$this->penandaTangan($this->tempatTanggal(), $this->jabatanPengurus, $this->pengurus)],
        );
    }

    public function penandaTangan(string $atas, string $jabatan, ?Pegawai $pegawai): array
    {
        return [
            'atas' => $atas,
            'jabatan' => $jabatan,
            'nama' => $pegawai?->nama,
            'nip' => $pegawai?->nip,
        ];
    }

    public function tempatTanggal(): string
    {
        return config('inventaris.tempat_ttd') . ', ' . $this->tanggalTtd->locale('id')->translatedFormat('j F Y');
    }

    /** Parameter query untuk tautan unduh Excel / cetak dengan filter yang sama. */
    public static function parameterDari(Request $request): array
    {
        return array_filter($request->only(array_keys(self::aturanValidasi())), fn ($v) => filled($v));
    }
}
