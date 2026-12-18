<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Bidang;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\RiwayatPengguna;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Master pegawai: pengguna aset dan penanggung jawab ruangan (khusus admin).
 */
class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::with('bidang')->withCount(['barang', 'lokasi'])->orderBy('nama');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('nama', 'LIKE', "%{$q}%")
                ->orWhere('nip', 'LIKE', '%' . Pegawai::normalisasiNip($q) . '%')
                ->orWhere('jabatan', 'LIKE', "%{$q}%"));
        }

        return view('pegawai.index', [
            'pegawai' => $query->paginate(50)->withQueryString(),
            'judul' => 'Kelola Pegawai'
        ]);
    }

    public function create()
    {
        return view('pegawai.create', $this->dataForm() + ['judul' => 'Tambah Pegawai']);
    }

    public function store(Request $request)
    {
        $pegawai = Pegawai::create($this->validasi($request));

        $this->catatLog('TAMBAH', 'Menambah pegawai: ' . $pegawai->label);

        return redirect()->route('pegawai.index')
                         ->with('success', 'Pegawai berhasil ditambahkan.');
    }

    public function edit(Pegawai $pegawai)
    {
        return view('pegawai.edit', $this->dataForm() + [
            'pegawai' => $pegawai,
            'pegawaiLain' => Pegawai::where('id', '<>', $pegawai->id)->orderBy('nama')->get(),
            'judul' => 'Edit Pegawai'
        ]);
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $pegawai->update($this->validasi($request, $pegawai));

        $this->catatLog('UBAH', 'Mengubah pegawai: ' . $pegawai->label);

        return redirect()->route('pegawai.index')
                         ->with('success', 'Data pegawai berhasil diubah.');
    }

    public function destroy(Pegawai $pegawai)
    {
        $dipakai = $pegawai->barang()->withTrashed()->exists()
            || $pegawai->lokasi()->exists()
            || $pegawai->riwayatPengguna()->exists();

        if ($dipakai) {
            return redirect()->route('pegawai.index')
                             ->with('error', 'Gagal: Pegawai ini punya aset, ruangan, atau riwayat. Nonaktifkan saja, atau gabungkan ke pegawai lain.');
        }

        $label = $pegawai->label;
        $pegawai->delete();

        $this->catatLog('HAPUS', 'Menghapus pegawai: ' . $label);

        return redirect()->route('pegawai.index')
                         ->with('success', 'Pegawai berhasil dihapus.');
    }

    /**
     * Gabungkan pegawai duplikat (mis. nama sama dengan penulisan gelar berbeda)
     * ke pegawai tujuan: semua aset, ruangan, dan riwayatnya dipindahkan.
     */
    public function gabung(Request $request, Pegawai $pegawai)
    {
        $validated = $request->validate([
            'id_tujuan' => ['required', Rule::exists('pegawai', 'id')->whereNot('id', $pegawai->id)],
        ]);
        $tujuan = Pegawai::findOrFail($validated['id_tujuan']);

        DB::transaction(function () use ($pegawai, $tujuan) {
            // Update massal (tanpa event model): ini koreksi data, bukan perpindahan pengguna
            Barang::withTrashed()->where('id_pengguna', $pegawai->id)->update(['id_pengguna' => $tujuan->id]);
            Lokasi::where('id_penanggung_jawab', $pegawai->id)->update(['id_penanggung_jawab' => $tujuan->id]);
            RiwayatPengguna::where('id_pegawai', $pegawai->id)->update(['id_pegawai' => $tujuan->id]);

            // Lengkapi data tujuan yang masih kosong dari data duplikat
            $tujuan->fill(array_filter([
                'nip' => $tujuan->nip ? null : $pegawai->nip,
                'jabatan' => $tujuan->jabatan ? null : $pegawai->jabatan,
                'id_bidang' => $tujuan->id_bidang ? null : $pegawai->id_bidang,
                'id_user' => $tujuan->id_user ? null : $pegawai->id_user,
            ]));
            $pegawai->delete(); // hapus dulu agar NIP unik bisa dipindah
            $tujuan->save();
        });

        $this->catatLog('GABUNG', 'Menggabungkan pegawai "' . $pegawai->nama . '" ke "' . $tujuan->nama . '"');

        return redirect()->route('pegawai.index', ['q' => $tujuan->nama])
                         ->with('success', 'Pegawai berhasil digabungkan.');
    }

    private function dataForm(): array
    {
        return [
            'bidang' => Bidang::with('dinas')->orderBy('nama_bidang')->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ];
    }

    private function validasi(Request $request, ?Pegawai $pegawai = null): array
    {
        $request->merge(['nip' => Pegawai::normalisasiNip($request->input('nip'))]);

        return $request->validate([
            'nip' => ['nullable', 'digits_between:8,30', Rule::unique('pegawai', 'nip')->ignore($pegawai?->id)],
            'nama' => 'required|string|max:150',
            'jabatan' => 'nullable|string|max:150',
            'id_bidang' => 'nullable|exists:bidang,id',
            'id_user' => ['nullable', 'exists:users,id', Rule::unique('pegawai', 'id_user')->ignore($pegawai?->id)],
            'aktif' => 'required|boolean',
        ], [
            'id_user.unique' => 'Akun ini sudah ditautkan ke pegawai lain.',
        ]);
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'pegawai',
            'keterangan' => $keterangan,
        ]);
    }
}
