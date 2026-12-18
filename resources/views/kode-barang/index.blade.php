<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Master Kode Barang' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>{{ $judul }}</h3>
                    <hr class="my-3">

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="d-flex justify-content-start mb-3">
                        <a href="{{ route('kode-barang.create') }}" class="btn btn-success me-2">Tambah Kode</a>
                        <a href="{{ route('kode-barang.importForm') }}" class="btn btn-info me-2">Impor Daftar Resmi</a>
                    </div>

                    @if ( > 0)
                        <div class="alert alert-warning">
                            Ada <strong>{{  }}</strong> kode yang didaftarkan otomatis dari data aset dan belum dicocokkan
                            dengan daftar resmi Permendagri. Uraiannya diambil dari nama barang.
                            <a href="{{ route('kode-barang.index', ['status' => 'belum']) }}">Tampilkan</a>
                        </div>
                    @endif

                    <form action="{{ route('kode-barang.index') }}" method="get" class="row g-2 mb-3">
                        <div class="col-md-6">
                            <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari awalan kode (1.3.2.05) atau uraian">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">Semua</option>
                                <option value="belum" @selected(request('status') === 'belum')>Belum terverifikasi</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex">
                            <button type="submit" class="btn btn-primary me-2 w-100">Cari</button>
                            <a href="{{ route('kode-barang.index') }}" class="btn btn-secondary w-100">Reset</a>
                        </div>
                    </form>


                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Uraian</th>
                                    <th>Level</th>
                                    <th>KIB</th>
                                    <th>Jumlah Aset</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kode as $item)
                                <tr>
                                    <td><code>{{ $item->kode }}</code></td>
                                    <td>
                                        {{ $item->uraian }}
                                        @unless ($item->terverifikasi) <span class="badge bg-warning text-dark">belum terverifikasi</span> @endunless
                                    </td>
                                    <td>{{ $item->nama_level }}</td>
                                    <td>{{ $item->kib ?? '-' }}</td>
                                    <td>{{ $item->barang_count }}</td>
                                    <td>
                                        <a href="{{ route('kode-barang.edit', $item->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                        @if ($item->barang_count == 0)
                                            <form action="{{ route('kode-barang.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kode ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada kode barang.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $kode->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
