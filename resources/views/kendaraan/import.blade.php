<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Impor Data Kendaraan</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <div class="alert alert-info">
                        Unggah file Excel berisi sheet <em>Daftar Penanggung Jawab Kendaraan</em> (lampiran SK) apa adanya.
                        <ul class="mb-0 mt-2">
                            <li>Setiap baris dicocokkan ke aset lewat <strong>nomor rangka atau nomor mesin</strong> yang tercatat di kolom No. Sertifikat/Pabrik/Rangka/Mesin aset. Jadi impor Buku Inventaris dulu.</li>
                            <li>Penanggung jawab menjadi <strong>pengguna aset</strong> dan didaftarkan ke master Pegawai bila belum ada; jabatannya ikut diisi.</li>
                            <li>Baris "RODA 4" / "RODA 2" menentukan jenis kendaraan. Impor ulang memperbarui data yang sama.</li>
                        </ul>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form action="{{ route('kendaraan.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label">File Excel</label>
                            <input type="file" class="form-control" id="file" name="file" accept=".xls,.xlsx" required>
                        </div>
                        <div class="mb-3">
                            <label for="nama_sheet" class="form-label">Nama Sheet (opsional)</label>
                            <input type="text" class="form-control" id="nama_sheet" name="nama_sheet" placeholder="Default: sheet yang namanya mengandung KENDARAAN">
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('kendaraan.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Impor</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
