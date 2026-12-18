<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Impor Daftar Kode Barang' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Impor Daftar Kode Barang Resmi</h3>
                    <hr class="my-3">

                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="alert alert-info">
                        Unggah daftar kode barang Permendagri 108/2016 (CSV/XLS/XLSX). Di setiap baris, sel pertama yang
                        berformat kode (contoh <code>1.3.2.05.002.006.002</code>) dibaca sebagai kode, dan sel teks setelahnya
                        sebagai uraian. Baris judul dan baris lain dilewati.
                        Kode yang sudah ada akan diperbarui uraiannya dan ditandai <strong>terverifikasi</strong>.
                    </div>

                    <form action="{{ route('kode-barang.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label">File Daftar Kode</label>
                            <input class="form-control @error('file') is-invalid @enderror" type="file" id="file" name="file" required
                                   accept=".csv, .xls, .xlsx">
                            @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <hr class="my-3">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('kode-barang.index') }}" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Impor</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
