<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Dinas;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Kelola akun pengguna (khusus admin). Registrasi publik ditutup,
 * jadi semua akun dibuat dari sini.
 */
class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::with(['peran', 'dinas'])->orderBy('aktif', 'desc')->orderBy('name', 'asc')->get(),
            'judul' => 'Kelola User'
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'peran' => Peran::orderBy('id')->get(),
            'dinas' => Dinas::orderBy('nama_dinas')->get(),
            'judul' => 'Tambah User Baru'
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'id_peran' => 'required|exists:peran,id',
            'id_dinas' => 'nullable|exists:dinas,id',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Dibuat oleh admin, jadi email dianggap sudah terverifikasi
        $user = User::create($validated + ['aktif' => true]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->catatLog('TAMBAH', 'Menambah user baru: ' . $user->name . ' (' . $user->email . ')');

        return redirect()->route('users.index')
                         ->with('success', 'User baru berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'peran' => Peran::orderBy('id')->get(),
            'dinas' => Dinas::orderBy('nama_dinas')->get(),
            'judul' => 'Edit User'
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'id_peran' => 'required|exists:peran,id',
            'id_dinas' => 'nullable|exists:dinas,id',
            'aktif' => 'required|boolean',
            // Kosongkan bila password tidak diganti
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $tetapAdminAktif = (int) $validated['id_peran'] === User::PERAN_ADMIN && $validated['aktif'];

        if ($user->is(Auth::user()) && ! $tetapAdminAktif) {
            return back()->withInput()
                         ->with('error', 'Anda tidak bisa menurunkan peran atau menonaktifkan akun Anda sendiri.');
        }

        if ($user->isAdmin() && $user->aktif && ! $tetapAdminAktif && $this->jumlahAdminAktif() <= 1) {
            return back()->withInput()
                         ->with('error', 'Harus ada minimal satu administrator aktif.');
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        $this->catatLog('UBAH', 'Mengubah user: ' . $user->name . ' (' . $user->email . ')'
            . (isset($validated['password']) ? ', password diganti' : ''));

        return redirect()->route('users.index')
                         ->with('success', 'Data user berhasil diubah.');
    }

    /**
     * User tidak dihapus permanen (masih dirujuk log & peminjaman), hanya dinonaktifkan.
     */
    public function destroy(User $user)
    {
        if ($user->is(Auth::user())) {
            return redirect()->route('users.index')
                             ->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        if ($user->isAdmin() && $user->aktif && $this->jumlahAdminAktif() <= 1) {
            return redirect()->route('users.index')
                             ->with('error', 'Harus ada minimal satu administrator aktif.');
        }

        $user->update(['aktif' => false]);

        $this->catatLog('NONAKTIF', 'Menonaktifkan user: ' . $user->name . ' (' . $user->email . ')');

        return redirect()->route('users.index')
                         ->with('success', 'User berhasil dinonaktifkan.');
    }

    private function jumlahAdminAktif(): int
    {
        return User::where('id_peran', User::PERAN_ADMIN)->where('aktif', true)->count();
    }

    private function catatLog(string $aksi, string $keterangan): void
    {
        LogAktivitas::create([
            'id_pengguna' => Auth::id(),
            'aksi' => $aksi,
            'tabel' => 'users',
            'keterangan' => $keterangan,
        ]);
    }
}
