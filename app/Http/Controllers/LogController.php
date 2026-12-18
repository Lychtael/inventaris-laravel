<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;

class LogController extends Controller
{
    /**
     * Menampilkan halaman riwayat aktivitas.
     * Diterjemahkan dari LogController.php -> index()
     * dan Log_model.php -> getAllLog()
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'tabel' => 'nullable|string|max:50',
            'aksi' => 'nullable|string|max:50',
            'id_pengguna' => 'nullable|integer',
            'id_record' => 'nullable|integer',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'q' => 'nullable|string|max:100',
        ]);

        $log = LogAktivitas::with('pengguna')
            ->when($filter['tabel'] ?? null, fn ($q, $v) => $q->where('tabel', $v))
            ->when($filter['aksi'] ?? null, fn ($q, $v) => $q->where('aksi', $v))
            ->when($filter['id_pengguna'] ?? null, fn ($q, $v) => $q->where('id_pengguna', $v))
            ->when($filter['id_record'] ?? null, fn ($q, $v) => $q->where('id_record', $v))
            ->when($filter['dari'] ?? null, fn ($q, $v) => $q->where('dibuat_pada', '>=', $v))
            ->when($filter['sampai'] ?? null, fn ($q, $v) => $q->where('dibuat_pada', '<', \Illuminate\Support\Carbon::parse($v)->addDay()))
            ->when($filter['q'] ?? null, fn ($q, $v) => $q->where('keterangan', 'like', "%{$v}%"))
            ->orderBy('dibuat_pada', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50)
            ->withQueryString();

        return view('log.index', [
            'log' => $log,
            'filter' => $filter,
            'daftar_tabel' => LogAktivitas::distinct()->orderBy('tabel')->pluck('tabel'),
            'daftar_aksi' => LogAktivitas::distinct()->orderBy('aksi')->pluck('aksi'),
            'daftar_user' => User::orderBy('name')->get(['id', 'name']),
            'judul' => 'Riwayat Aktivitas',
        ]);
    }
}