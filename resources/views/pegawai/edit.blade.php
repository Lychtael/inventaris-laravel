<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Edit Pegawai' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Formulir Edit Pegawai</h3>
                    <hr class="my-3">

                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <form action="{{ route('pegawai.update', $pegawai->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('pegawai._form')

                        <hr class="my-3">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('pegawai.index') }}" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>

                    <hr class="my-4">
                    <h5>Gabungkan ke Pegawai Lain</h5>
                    <p class="text-muted mb-2">
                        Pakai bila pegawai ini adalah duplikat (mis. nama sama dengan penulisan gelar berbeda).
                        Semua aset, ruangan, dan riwayat milik <strong>{{ $pegawai->nama }}</strong> dipindahkan ke pegawai tujuan,
                        lalu data ini dihapus.
                    </p>
                    <form action="{{ route('pegawai.gabung', $pegawai->id) }}" method="POST" class="row g-2"
                          onsubmit="return confirm('Gabungkan pegawai ini? Tindakan ini tidak bisa dibatalkan.');">
                        @csrf
                        <div class="col-md-8">
                            <select name="id_tujuan" class="form-select @error('id_tujuan') is-invalid @enderror" required>
                                <option value="">-- Pilih pegawai tujuan --</option>
                                @foreach ($pegawaiLain as $item)
                                    <option value="{{ $item->id }}">{{ $item->label }}{{ $item->nip ? ' - NIP ' . $item->nip : '' }}</option>
                                @endforeach
                            </select>
                            @error('id_tujuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-outline-danger w-100">Gabungkan</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>